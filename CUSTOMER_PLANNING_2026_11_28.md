# Customer traveler requirements and planning basket — 2026-11-28

Customer traveler policy version 3 requires firstName, lastName, birthDate, gender, nationality, phone, email, address, city, postalCode, region and billing country before requests/basket writes. Residence country is no longer requested. Passport remains conditional on service requirements; tax number remains optional. Existing authentication and professional onboarding are unchanged.

PUT /me/basket/items/{id} accepts type=planning and plan=<TripPlan snapshot>. It validates customer ownership/profile, item ID, payload size, destinations, counts and lodging. Server home_config controls planningFee. Stored paymentStatus is always notCollected; no payments or reservations are created. Existing GET/DELETE basket routes handle planning items. Repeated PUT updates the same owner-scoped item/revision.

Apply database/migration_2026_11_28_planning_basket.sql once. The owner-only planning-setup.php page applies this additive basket enum migration with CSRF protection. It preserves current rows. Payments are explicitly deferred to a future Redsys integration.

Validation: tests/planning-basket-test.php uses local isolated MariaDB, creates synthetic users only, cleans fixtures, checks required billing fields, conditional passport, idempotence, fee authority and rejected malformed/unauthorized requests.


## Guardar creaciones sin documentación — 0.0.1 (26), 2026-11-28
Se retira require_traveler_profile exclusivamente de save_planning_basket. Guardar un planning editable requiere cuenta de cliente, pero no datos de viajero ni documentación. Conserva límites de tamaño, validación del plan, propiedad, control de tipo de cesta, contador y paymentStatus=notCollected. Identificadores limitados a los 36 caracteres reales de basket_items.id para evitar errores SQL por IDs demasiado largos. No se activa Redsys ni se cambian los controles de solicitudes/reservas reales. La futura pasarela deberá revalidar el perfil en el servidor al pagar. Metadata planningBasketVersion=2.

Flutter conserva el borrador local y permite añadir el planning a cesta sin abrir datos del viajero. Si hace falta cuenta para el guardado remoto, abre solo el acceso existente y mantiene el planning. El botón de pago sigue desactivado hasta integrar Redsys.

Registro profesional: guardados serializados y recuperación acotada de VERSION_CONFLICT mediante lectura de revisión actual y comparación de tres versiones del borrador. Combina solo campos independientes; documentos por requirementId. No sobreescribe cambios distintos al mismo documento/campo, no reintenta sobre perfiles suspendidos y comprueba el propietario entre peticiones. Una respuesta perdida ya guardada se reconoce sin repetir la escritura. Los cambios hechos mientras se guarda se conservan sobre el resultado confirmado. Antes de abrir el selector de documentos termina el guardado pendiente y evita autosaves redundantes por el cambio de aplicación durante la selección. No se desactiva la revisión optimista del servidor, la matriz documental ni los permisos de publicación.

Validación: 18 pruebas Flutter, incluido perfil incompleto guardando planning y tres documentos con revisión intermedia/respuesta perdida; análisis limpio. 11 comprobaciones HTTP autenticadas con cliente sintético sin datos del viajero: guarda/lista/elimina planning propio, otro cliente no lo ve y solicitudes reales siguen exigiendo perfil completo. Sin migración, cambios de autenticación, Firebase, OTP ni SMTP.
