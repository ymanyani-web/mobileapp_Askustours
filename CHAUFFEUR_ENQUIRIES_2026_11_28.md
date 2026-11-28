# Chófer personalizado — 2026-11-28

El formulario reutiliza el acceso, perfil del viajero y controles profesionales existentes. Las consultas a medida se almacenan en trip_requests con requestType=chauffeur, sin nuevas tablas ni cambios en Firebase/OTP/SMTP.

## API
- GET/POST /me/driver-requests, GET/PATCH /me/driver-requests/{id}, siempre autenticados y limitados al cliente propietario.
- POST: Idempotency-Key obligatorio, perfil completo, usuario verificado, máximos de tamaño/capacidad/fechas y 20 solicitudes por cliente cada 24 horas. Bloqueo del usuario durante el alta para serializar el límite y los reintentos. No acepta precios ni estados suministrados por el cliente.
- GET colección usa cursores opacos; Flutter recorre la colección con el repositorio existente.
- PATCH solo permite aceptar un presupuesto vigente concreto (versión y revisión), o cancelar antes de confirmar. Aceptar exige móvil verificado. No cobra.

## Estados
new → in_review → proposal_sent → awaiting_acceptance → accepted → confirmed → completed, con cancelación controlada. proposal_sent ya permite aceptar; awaiting_acceptance es un paso opcional de seguimiento. Solo el cliente acepta. Solo administración/gestor revisa, presupuesta y confirma. Revisores solo consultan.

Los presupuestos incluyen importe total EUR, condiciones, caducidad y versión. Una nueva propuesta invalida la aceptación anterior. No puede reenviarse un presupuesto después de confirmar.

La confirmación exige un servicio publicado, proveedor profesional operativo, actividad y servicio aprobados, vehículo aprobado con documentación vigente, requisitos comerciales/legales/de cobro y disponibilidad publicada para ambos trayectos. También comprueba capacidad, cuenta del cliente habilitada y pasaporte privado cuando el servicio lo exige. Crea quotes y reservations existentes dentro de la misma transacción; una aceptación del cliente por sí sola no crea una reserva confirmada. Las reservas quedan payment_status=notCollected. Cambios finales desde el panel de reservas se reflejan también al consultar la solicitud.

## Panel
reservations.php enlaza a driver-requests.php. Filtros independientes, datos del trayecto, presupuesto, condiciones, revisión y selección del servicio para confirmar. CSRF, control de rol y revisión optimista. Audit log para cada transición. El resumen contabiliza solicitudes aún no convertidas sin duplicar reservas; las consultas de itinerario excluyen chófer.

## Validación
- 27 comprobaciones de validación y transiciones: tests/chauffeur-policy-test.php.
- 27 comprobaciones HTTP autenticadas sobre MariaDB aislada: alta, reintento, conflicto, propietario, aprobación prohibida al cliente, condiciones/versiones y cancelación.
- 13 comprobaciones adicionales del flujo completo con proveedor y vehículo sintéticos aprobados, creando una reserva real en la base local, confirmando paymentStatus=notCollected y finalizándola.
- Pruebas Flutter del formulario RTL a 320 px, reutilización del perfil y ausencia de éxito cuando falla el servidor.

No se han enviado solicitudes de prueba con cuentas reales de producción ni contratado servicios externos. No hay integración Redsys activa.


## Propuestas con acceso directo al pago — 2026-11-28
La app actual sustituye Aceptar propuesta por Continuar al pago. No envía un PATCH accepted y no pide una segunda confirmación de la agencia. El GET autenticado /me/driver-requests/{id}/checkout?revision=N&proposalVersion=N es de solo lectura: exige propietario, móvil verificado, datos del viajero completos, estado abierto y propuesta vigente con revisión/versión exactas. Devuelve reference, requestId, proposal, paymentAvailable:false, paymentStatus:notCollected, unavailableReason:REDSYS_NOT_CONFIGURED. No crea una reserva ni cobra.

Redsys sigue sin integrar por decisión del titular; no se admiten datos de tarjeta ni se devuelve una URL de pago ficticia. Su integración futura debe revalidar servicio, vehículo, disponibilidad/capacidad, perfil/documentación y condiciones comerciales en servidor, crear una orden idempotente y confirmar exclusivamente mediante notificación de pago autenticada. No conectar un simple clic cliente a confirmed/paid.

Se conserva PATCH accepted y la confirmación administrativa exclusivamente por compatibilidad con versiones antiguas. El panel oculta ese flujo salvo en aceptaciones históricas. Administración puede enviar propuesta desde new o in_review; nuevas propuestas invalidan versiones previas. Listado paginado de 25, búsqueda, cuatro grupos con contadores y detalle separado. No hay migración SQL ni cambios en Firebase, OTP o SMTP.

Validación: 37 comprobaciones PHP de política; 18 comprobaciones HTTP sobre clientes sintéticos y MariaDB local, incluyendo dueño, caducidad/revisión, ausencia de mutaciones y POST no admitido. Siete pruebas Flutter del flujo de chófer: resumen de pago sin aceptación/cobro, propuesta caducada y verificación de móvil reutilizada. Revisión visual local de listado y detalle.


## Avisos y plazos — 0.0.1 (25), 2026-11-28
- reservations.php muestra contador y seis últimas peticiones personalizadas sin abrir la segunda página; acceso legible con texto blanco. Sin duplicar reservas convertidas.
- Pago: paymentAdvanceDays (1–30, inicial 2); expiresAt se limita al menor de vigencia solicitada y salida menos antelación. Se rechazan propuestas sin plazo futuro. Las propuestas históricas se proyectan con ese límite, y checkout/aceptación lo validan. Redsys sigue desactivado.
- Cancelación: cancellationAdvanceHours solo 6/12/24/48 (inicial 48). GET de solicitud añade cancellationDeadline y canCancel. PATCH cancel devuelve 409 CANCELLATION_WINDOW_CLOSED después del plazo; administración conserva cancelación excepcional auditada. Sin penalizaciones o devoluciones automáticas.
- Condiciones: mensaje inicial solicitado por el titular, editable/borrable, solo al preparar una nueva propuesta; se conservan los textos enviados previamente.
- GET /me/notifications: proyección privada de auditoría de respuestas de chófer, actualizaciones de reservas propias, avisos profesionales existentes y ofertas publicadas con recurso disponible. Incluye items(id hash estable,type,title/body es/en/ar o texto editorial,target,targetId,createdAt nullable,offer nullable,read) y unreadCount. Máximo 100 elementos; no incluye favoritos, demostraciones ni solicitudes enviadas por el propio cliente.
- POST /me/notifications/read: {ids:[hash]}; máximo 100, IDs válidos y presentes en el feed del propietario. Recibos persistentes en profile_json._notificationReadIds (hasta 500), escritura serializada con bloqueo del usuario y JSON_SET, sin nuevas tablas. No se permite marcar avisos ajenos.
- Campana sin punto si no hay pendientes, punto rojo solo con avisos sin leer. Bandeja localizada, abrir destino y marcar leídas. Refresco en primer plano cada 30 s y al volver a la app, reutilizando el ciclo existente; no son notificaciones push del sistema operativo. Errores temporales conservan la última lista.
- Metadata notificationsVersion=1, chauffeurEnquiriesVersion=3. Sin cambios en autenticación, Firebase, OTP, SMTP ni esquema MySQL.

Validación local: 50 pruebas de política PHP y 28 HTTP autenticadas (propietario, lectura persistente, nueva respuesta no leída, límites de pago y cancelación fuera de plazo). 12 pruebas Flutter de campana/lectura/navegación/chófer/perfil; análisis limpio. Vista de panel revisada con clientes sintéticos.
