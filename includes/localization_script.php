<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputs = document.querySelectorAll('input, select, textarea');
    
    inputs.forEach(input => {
        // Al ser inválido, ponemos el mensaje en español
        input.addEventListener('invalid', (e) => {
            if (input.validity.valueMissing) {
                input.setCustomValidity('Este campo es obligatorio');
            } else if (input.validity.typeMismatch && input.type === 'email') {
                input.setCustomValidity('Por favor, introduce una dirección de correo válida');
            } else {
                input.setCustomValidity('Formato no válido');
            }
        });

        // Al escribir, reseteamos para que vuelva a validar
        input.addEventListener('input', () => {
            input.setCustomValidity('');
        });
    });
});
</script>
