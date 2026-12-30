import type { PasskeyError } from '@laravel/passkeys';

/**
 * Traduce los errores de `@laravel/passkeys`, cuyos textos vienen fijos en inglés.
 * Los errores de validación del servidor (422) ya llegan traducidos.
 */
export function passkeyErrorMessage(error: PasskeyError | null): string | null {
    if (!error) {
        return null;
    }

    switch (error.name) {
        case 'NotSupportedError':
            return 'Este navegador no admite llaves de acceso.';
        case 'UserCancelledError':
            return 'Se canceló la operación con la llave de acceso.';
        case 'PasskeyExistsError':
            return 'Este dispositivo ya está registrado como llave de acceso.';
        case 'InvalidDomainError':
            return 'No se pueden usar llaves de acceso en este dominio. En desarrollo, usa localhost.';
        case 'ServerError': {
            const status = 'status' in error ? error.status : null;

            if (status === 422) {
                return error.message;
            }

            if (status === 429) {
                return 'Demasiados intentos. Espera un momento y vuelve a intentarlo.';
            }
        }
    }

    return 'No se pudo completar la operación con la llave de acceso. Inténtalo de nuevo.';
}
