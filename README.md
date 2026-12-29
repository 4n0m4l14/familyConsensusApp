# Family Consensus App

Family Consensus App es una aplicación web progresiva (PWA) diseñada para ayudar a las familias a tomar decisiones democráticas a través de debates, sistemas de puntos y delegación de votos (democracia líquida).

## Características principales

- **Sistema de debate**: Argumenta a favor o en contra de las decisiones familiares y visualiza los costes estimados de las decisiones.
- **Democracia líquida**: Delega tus votos en temas específicos a otros miembros de la familia con más conocimiento en la materia.
- **Notificaciones Push**: Recibe alertas en tiempo real sobre nuevas decisiones, votaciones o debates a través de notificaciones web push nativas, sin necesidad de polling.
- **PWA instalable**: Instala la aplicación en tu dispositivo móvil o de escritorio para tener una experiencia de aplicación nativa completa.
- **Panel de administración**: Los administradores de la familia pueden gestionar miembros, ajustar pesos de votación y revisar métricas.

## Despliegue en VPS (Hosting Propio)

Este proyecto está preparado para ser alojado (self-hosted) fácilmente en un Servidor Privado Virtual (VPS) utilizando Docker y Nginx (como proxy inverso).

### Requisitos Previos

- Servidor Linux (Ubuntu/Debian u otras distribuciones compatibles)
- [Docker](https://docs.docker.com/engine/install/)
- [Docker Compose](https://docs.docker.com/compose/install/)
- Servidor web Nginx u otro proxy inverso.

### Instalación Rápida con Asistente

Hemos creado un asistente de despliegue interactivo en Bash que configurará los puertos dinámicamente, generará criptográficamente las claves VAPID para las notificaciones web push y preparará la plantilla de Nginx configurada para tu dominio.

1. Clona el repositorio en tu servidor:
   ```bash
   git clone https://github.com/tu-usuario/familyConsensusApp.git
   cd familyConsensusApp
   ```

2. Haz ejecutable el script y córrelo:
   ```bash
   chmod +x deploy.sh
   ./deploy.sh
   ```

3. Sigue las instrucciones del asistente en pantalla. El script automáticamente:
   - Detectará si los puertos de la base de datos o web por defecto están siendo usados en tu máquina y te pedirá alternativas.
   - Generará y configurará automáticamente las claves VAPID seguras guardándolas en tu archivo `.env`.
   - Generará una plantilla pre-configurada de proxy reverso Nginx.
   - Iniciará los contenedores de Docker si así lo decides.

### Configurar HTTPS / SSL (Obligatorio para PWA)

Las PWA y las notificaciones Web Push requieren de un contexto seguro (HTTPS). Una vez que Nginx esté enrutando tráfico hacia tu puerto local usando la plantilla generada, usa [Certbot](https://certbot.eff.org/) para obtener un certificado SSL gratuito:

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d tu-dominio.com
```

## Licencia

Este proyecto se distribuye bajo la Licencia MIT. Consulta el archivo `LICENSE` para más detalles. Eres libre de utilizar el código, modificarlo, y distribuirlo en proyectos personales o comerciales.
