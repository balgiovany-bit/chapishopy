<?php

namespace App\Enums;

enum EventoAuditoria: string
{
    case InicioSesionExitoso = 'inicio_sesion_exitoso';
    case InicioSesionFallido = 'inicio_sesion_fallido';
    case CierreSesion = 'cierre_sesion';
    case CuentaClienteCerrada = 'cuenta_cliente_cerrada';
    case DosFactoresFallido = 'dos_factores_fallido';
    case DosFactoresActivado = 'dos_factores_activado';
    case DosFactoresDesactivado = 'dos_factores_desactivado';
    case CodigosRecuperacionRegenerados = 'codigos_recuperacion_regenerados';
    case ContrasenaCambiada = 'contrasena_cambiada';
    case ContrasenaRestablecida = 'contrasena_restablecida';
    case AccesoDenegado = 'acceso_denegado';
    case TiendaRegistrada = 'tienda_registrada';
    case TiendaCreada = 'tienda_creada';
    case TiendaActualizada = 'tienda_actualizada';
    case TiendaEstadoCambiado = 'tienda_estado_cambiado';
    case TiendaRetirada = 'tienda_retirada';
    case SuscripcionCambiada = 'suscripcion_cambiada';
    case UsuarioCreado = 'usuario_creado';
    case UsuarioActualizado = 'usuario_actualizado';
    case ImpersonacionIniciada = 'impersonacion_iniciada';
    case ImpersonacionFinalizada = 'impersonacion_finalizada';
    case ImpersonacionCaducada = 'impersonacion_caducada';
    case AccionImpersonada = 'accion_impersonada';
    case PedidoCreado = 'pedido_creado';
    case PedidoEstadoCambiado = 'pedido_estado_cambiado';
    case CredencialesPasarelaCambiadas = 'credenciales_pasarela_cambiadas';
    case ComprobanteValidado = 'comprobante_validado';
    case ComprobanteRechazado = 'comprobante_rechazado';
    case PagoConfirmado = 'pago_confirmado';
    case WebhookRechazado = 'webhook_rechazado';
    case DocumentoFiscalEmitido = 'documento_fiscal_emitido';
    case DocumentoFiscalReintentado = 'documento_fiscal_reintentado';
    case DocumentoFiscalAnulado = 'documento_fiscal_anulado';
    case DevolucionRegistrada = 'devolucion_registrada';
    case DevolucionAprobada = 'devolucion_aprobada';
    case DevolucionRechazada = 'devolucion_rechazada';
    case ReembolsoRegistrado = 'reembolso_registrado';
    case PlanCreado = 'plan_creado';
    case PlanActualizado = 'plan_actualizado';
    case SolicitudCreada = 'solicitud_creada';
    case SolicitudRespondida = 'solicitud_respondida';
    case SolicitudActualizada = 'solicitud_actualizada';
    case ComunicadoPublicado = 'comunicado_publicado';
    case ComunicadoRetirado = 'comunicado_retirado';
    case CampanaEnviada = 'campana_enviada';
    case DemostracionCargada = 'demostracion_cargada';
    case CobroRegistrado = 'cobro_registrado';
    case CobroAnulado = 'cobro_anulado';
    case GastoRegistrado = 'gasto_registrado';
    case GastoActualizado = 'gasto_actualizado';
    case GastoRetirado = 'gasto_retirado';
    case DatosExportados = 'datos_exportados';

    public function etiqueta(): string
    {
        return match ($this) {
            self::InicioSesionExitoso => 'Inicio de sesión',
            self::InicioSesionFallido => 'Inicio de sesión fallido',
            self::CierreSesion => 'Cierre de sesión',
            self::CuentaClienteCerrada => 'Cuenta de comprador cerrada',
            self::DosFactoresFallido => 'Código de doble factor incorrecto',
            self::DosFactoresActivado => 'Doble factor activado',
            self::DosFactoresDesactivado => 'Doble factor desactivado',
            self::CodigosRecuperacionRegenerados => 'Códigos de recuperación regenerados',
            self::ContrasenaCambiada => 'Contraseña cambiada',
            self::ContrasenaRestablecida => 'Contraseña restablecida',
            self::AccesoDenegado => 'Acceso denegado',
            self::TiendaRegistrada => 'Tienda registrada',
            self::TiendaCreada => 'Tienda creada',
            self::TiendaActualizada => 'Tienda actualizada',
            self::TiendaEstadoCambiado => 'Estado de tienda cambiado',
            self::TiendaRetirada => 'Tienda retirada',
            self::SuscripcionCambiada => 'Suscripción cambiada',
            self::UsuarioCreado => 'Usuario creado',
            self::UsuarioActualizado => 'Usuario actualizado',
            self::ImpersonacionIniciada => 'Impersonación iniciada',
            self::ImpersonacionFinalizada => 'Impersonación finalizada',
            self::ImpersonacionCaducada => 'Impersonación caducada',
            self::AccionImpersonada => 'Acción bajo impersonación',
            self::PedidoCreado => 'Pedido creado',
            self::PedidoEstadoCambiado => 'Estado de pedido cambiado',
            self::CredencialesPasarelaCambiadas => 'Credenciales de pasarela cambiadas',
            self::ComprobanteValidado => 'Comprobante de transferencia validado',
            self::ComprobanteRechazado => 'Comprobante de transferencia rechazado',
            self::PagoConfirmado => 'Pago confirmado por la pasarela',
            self::WebhookRechazado => 'Webhook de pasarela rechazado',
            self::DocumentoFiscalEmitido => 'Documento fiscal emitido',
            self::DocumentoFiscalReintentado => 'Emisión de documento fiscal reintentada',
            self::DocumentoFiscalAnulado => 'Documento fiscal anulado',
            self::DevolucionRegistrada => 'Devolución registrada',
            self::DevolucionAprobada => 'Devolución aprobada',
            self::DevolucionRechazada => 'Devolución rechazada',
            self::ReembolsoRegistrado => 'Reembolso registrado',
            self::PlanCreado => 'Plan creado',
            self::PlanActualizado => 'Plan actualizado',
            self::SolicitudCreada => 'Solicitud de soporte creada',
            self::SolicitudRespondida => 'Solicitud de soporte respondida',
            self::SolicitudActualizada => 'Solicitud de soporte actualizada',
            self::ComunicadoPublicado => 'Comunicado publicado',
            self::ComunicadoRetirado => 'Comunicado retirado',
            self::CampanaEnviada => 'Campaña por correo enviada',
            self::DemostracionCargada => 'Tiendas de demostración cargadas',
            self::CobroRegistrado => 'Cobro de suscripción registrado',
            self::CobroAnulado => 'Cobro de suscripción anulado',
            self::GastoRegistrado => 'Gasto de la plataforma registrado',
            self::GastoActualizado => 'Gasto de la plataforma actualizado',
            self::GastoRetirado => 'Gasto de la plataforma retirado',
            self::DatosExportados => 'Datos exportados a Excel',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::InicioSesionFallido, self::DosFactoresFallido, self::AccesoDenegado, self::WebhookRechazado => 'peligro',
            self::CredencialesPasarelaCambiadas, self::ComprobanteValidado, self::ComprobanteRechazado, self::PagoConfirmado,
            self::DocumentoFiscalEmitido, self::DocumentoFiscalReintentado, self::DocumentoFiscalAnulado,
            self::DevolucionRegistrada, self::DevolucionAprobada, self::DevolucionRechazada, self::ReembolsoRegistrado => 'info',
            self::ImpersonacionIniciada, self::ImpersonacionFinalizada, self::ImpersonacionCaducada, self::AccionImpersonada => 'aviso',
            self::TiendaEstadoCambiado, self::TiendaRetirada, self::SuscripcionCambiada, self::PedidoEstadoCambiado, self::ContrasenaCambiada, self::ContrasenaRestablecida,
            self::DosFactoresActivado, self::DosFactoresDesactivado, self::CodigosRecuperacionRegenerados => 'info',
            self::CobroRegistrado, self::CobroAnulado, self::GastoRegistrado, self::GastoActualizado, self::GastoRetirado, self::DatosExportados => 'info',
            default => 'neutro',
        };
    }
}
