#!/bin/bash

# deploy.sh
# Script de despliegue interactivo para Family Consensus App en un VPS

# Colores para la salida
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo "=========================================================="
echo -e "${GREEN} Bienvenido al asistente de despliegue de Family Consensus${NC}"
echo "=========================================================="
echo "Este script detectará puertos en uso, configurará tu entorno,"
echo "generará las claves VAPID para notificaciones Push y te"
echo "dejará todo listo para usar con tu proxy inverso Nginx."
echo "=========================================================="
echo ""

# Función para comprobar si un comando existe
command_exists() {
    command -v "$1" >/dev/null 2>&1
}

# Verificaciones iniciales
if ! command_exists docker; then
    echo -e "${RED}❌ Error: Docker no está instalado.${NC} Por favor, instálalo antes de continuar."
    exit 1
fi

if ! command_exists docker-compose && ! docker compose version >/dev/null 2>&1; then
    echo -e "${RED}❌ Error: Docker Compose no está instalado.${NC} Por favor, instálalo."
    exit 1
fi

# Detectar comando correcto para docker compose
DOCKER_COMPOSE_CMD="docker-compose"
if ! command_exists docker-compose; then
    DOCKER_COMPOSE_CMD="docker compose"
fi

# Función para comprobar si un puerto está en uso
check_port() {
    local port=$1
    if ss -tuln | grep -q ":$port " ; then
        return 0 # En uso
    else
        return 1 # Libre
    fi
}

# Asegurar archivo .env privado desde plantilla
if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
    chmod 600 .env
    echo -e "${GREEN}✅ Creado .env desde .env.example (chmod 600). Revisa tus credenciales.${NC}"
fi

# 1. Configuración del puerto Web
# Obtenemos el puerto actual configurado en docker-compose.yml
CURRENT_WEB_PORT=$(grep -oP '127\.0\.0\.1:\K[0-9]+(?=:80)' docker-compose.yml || echo 48080)

echo -e "${YELLOW}Analizando puerto web (actual: $CURRENT_WEB_PORT)...${NC}"
if check_port $CURRENT_WEB_PORT; then
    echo -e "${RED}⚠️  El puerto $CURRENT_WEB_PORT ya está en uso en el servidor.${NC}"
    read -p "Introduce un puerto libre para la aplicación web (ej. 48081): " NEW_WEB_PORT
    WEB_PORT=${NEW_WEB_PORT:-48081}
else
    echo -e "${GREEN}✅ El puerto $CURRENT_WEB_PORT está libre.${NC}"
    read -p "¿Deseas usar el puerto $CURRENT_WEB_PORT para la web? (S/n): " confirm_web
    if [[ "$confirm_web" =~ ^[Nn]$ ]]; then
        read -p "Introduce el puerto que deseas usar: " WEB_PORT
    else
        WEB_PORT=$CURRENT_WEB_PORT
    fi
fi

# 2. Configuración del puerto MySQL
CURRENT_DB_PORT=$(grep -oP '127\.0\.0\.1:\K[0-9]+(?=:3306)' docker-compose.yml || echo 3306)

echo -e "${YELLOW}Analizando puerto de base de datos (actual: $CURRENT_DB_PORT)...${NC}"
if check_port $CURRENT_DB_PORT; then
    echo -e "${RED}⚠️  El puerto $CURRENT_DB_PORT ya está en uso en el servidor.${NC}"
    read -p "Introduce un puerto libre para MySQL (ej. 3307): " NEW_DB_PORT
    DB_PORT=${NEW_DB_PORT:-3307}
else
    echo -e "${GREEN}✅ El puerto $CURRENT_DB_PORT está libre.${NC}"
    read -p "¿Deseas usar el puerto $CURRENT_DB_PORT para la base de datos? (S/n): " confirm_db
    if [[ "$confirm_db" =~ ^[Nn]$ ]]; then
        read -p "Introduce el puerto que deseas usar: " DB_PORT
    else
        DB_PORT=$CURRENT_DB_PORT
    fi
fi

# Modificar docker-compose.yml con los nuevos puertos
echo ""
echo "Aplicando configuración de puertos en docker-compose.yml..."
sed -i "s/127\.0\.0\.1:[0-9]*:3306/127.0.0.1:$DB_PORT:3306/g" docker-compose.yml
sed -i "s/127\.0\.0\.1:[0-9]*:80/127.0.0.1:$WEB_PORT:80/g" docker-compose.yml
echo -e "${GREEN}✅ Puertos actualizados en docker-compose.yml${NC}"

# 3. Generación de Claves VAPID
echo ""
echo -e "${YELLOW}Generando claves VAPID para notificaciones Push web...${NC}"
echo "Descargando imagen temporal de Node (puede tardar un momento)..."

VAPID_OUTPUT=$(docker run --rm node:lts-alpine npx -y web-push generate-vapid-keys 2>/dev/null)

if [ $? -eq 0 ]; then
    VAPID_PUBLIC=$(echo "$VAPID_OUTPUT" | grep 'Public Key:' -A1 | tail -n1 | tr -d ' ' | tr -d '\r')
    VAPID_PRIVATE=$(echo "$VAPID_OUTPUT" | grep 'Private Key:' -A1 | tail -n1 | tr -d ' ' | tr -d '\r')
    
    echo -e "${GREEN}✅ Claves VAPID generadas exitosamente.${NC}"
    
    # Comprobar si ya existen en .env
    if grep -q "VAPID_PUBLIC_KEY" .env; then
        sed -i "s|^VAPID_PUBLIC_KEY=.*|VAPID_PUBLIC_KEY=$VAPID_PUBLIC|" .env
        sed -i "s|^VAPID_PRIVATE_KEY=.*|VAPID_PRIVATE_KEY=$VAPID_PRIVATE|" .env
    else
        echo "" >> .env
        echo "# Push Notifications VAPID Keys" >> .env
        echo "VAPID_PUBLIC_KEY=$VAPID_PUBLIC" >> .env
        echo "VAPID_PRIVATE_KEY=$VAPID_PRIVATE" >> .env
    fi
    echo -e "${GREEN}✅ Claves guardadas en tu archivo .env${NC}"
else
    echo -e "${RED}❌ Error al generar las claves VAPID.${NC} Deberás generarlas manualmente con 'npx web-push generate-vapid-keys' y añadirlas al .env."
fi

# 4. Configuración de Nginx
echo ""
echo -e "${YELLOW}Configuración del Reverse Proxy (Nginx)...${NC}"
echo "Para que la aplicación funcione como PWA (instalable) y reciba notificaciones Push,"
echo "los navegadores EXIGEN que la conexión sea segura (HTTPS)."
echo "Si introduces una IP (ej. 198.51.100.2), la app funcionará, pero NO podrás instalarla"
echo "ni recibir notificaciones hasta que configures SSL (recomendamos usar DuckDNS.org gratis)."
read -p "Introduce tu dominio o la IP pública de este servidor: " DOMAIN_NAME

if [ ! -z "$DOMAIN_NAME" ]; then
    NGINX_CONF="nginx_${DOMAIN_NAME}.conf"
    cat <<EOF > $NGINX_CONF
server {
    listen 80;
    server_name $DOMAIN_NAME;

    # Se recomienda redirigir a HTTPS después de usar Certbot
    # return 301 https://\$host\$request_uri;

    location / {
        proxy_pass http://127.0.0.1:$WEB_PORT;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        
        # Opciones recomendadas para WebSockets si la app los usa
        proxy_set_header Upgrade \$http_upgrade;
        proxy_set_header Connection "upgrade";
    }
}
EOF
    echo -e "${GREEN}✅ Se ha generado la plantilla de Nginx: $NGINX_CONF${NC}"
    
    echo ""
    echo -e "${YELLOW}Automatización de Nginx y SSL${NC}"
    read -p "¿Deseas que el script configure Nginx y solicite el certificado SSL automáticamente ahora? (S/n): " auto_nginx
    if [[ ! "$auto_nginx" =~ ^[Nn]$ ]]; then
        echo "Copiando configuración a /etc/nginx/sites-available/..."
        sudo cp $NGINX_CONF /etc/nginx/sites-available/
        echo "Activando el sitio en Nginx..."
        sudo ln -sf /etc/nginx/sites-available/$NGINX_CONF /etc/nginx/sites-enabled/
        echo "Reiniciando Nginx..."
        sudo systemctl restart nginx
        
        # Comprobar si parece ser una IP o un dominio
        if [[ $DOMAIN_NAME =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
            echo -e "${YELLOW}Has introducido una IP. No se puede generar un certificado SSL gratuito (Let's Encrypt) para IPs.${NC}"
            echo "Consigue un dominio (ej. en DuckDNS) y luego ejecuta manualmente: sudo certbot --nginx -d tu-dominio"
        else
            echo "Solicitando certificado SSL con Certbot..."
            if command_exists certbot; then
                sudo certbot --nginx -d $DOMAIN_NAME
            else
                echo -e "${RED}Certbot no está instalado.${NC} Ejecuta: sudo apt install certbot python3-certbot-nginx"
            fi
        fi
        AUTO_NGINX_DONE=true
    fi
fi

# 5. Levantando los contenedores
echo ""
read -p "¿Deseas levantar los contenedores ahora ($DOCKER_COMPOSE_CMD up -d)? (S/n): " start_docker
if [[ ! "$start_docker" =~ ^[Nn]$ ]]; then
    echo -e "${YELLOW}Iniciando contenedores...${NC}"
    $DOCKER_COMPOSE_CMD up -d
    echo -e "${GREEN}✅ Contenedores iniciados.${NC}"
else
    echo "Contenedores no iniciados. Recuerda ejecutar '$DOCKER_COMPOSE_CMD up -d' cuando estés listo."
fi

echo ""
echo "=========================================================="
echo -e "${GREEN}🎉 ¡Despliegue finalizado!${NC}"
if [ "$AUTO_NGINX_DONE" = true ]; then
    echo "¡Todo está configurado!"
    echo "Si Certbot tuvo éxito, accede a tu aplicación en: https://$DOMAIN_NAME"
    echo "Si usaste una IP o Certbot falló, accede en: http://$DOMAIN_NAME"
else
    echo "Siguientes pasos sugeridos para el administrador:"
    if [ ! -z "$DOMAIN_NAME" ]; then
        echo "1. Mueve tu configuración de Nginx: sudo cp $NGINX_CONF /etc/nginx/sites-available/"
        echo "2. Activa el sitio: sudo ln -s /etc/nginx/sites-available/$NGINX_CONF /etc/nginx/sites-enabled/"
        echo "3. Reinicia Nginx: sudo systemctl restart nginx"
        echo "4. Si usaste un DOMINIO, asegura el sitio (Obligatorio para PWA): sudo certbot --nginx -d $DOMAIN_NAME"
        echo "   (Si usaste una IP, considera conseguir un dominio gratuito como DuckDNS para poder usar HTTPS)"
    else
        echo "1. Configura tu proxy inverso para apuntar al puerto 127.0.0.1:$WEB_PORT"
    fi
fi
echo "=========================================================="
