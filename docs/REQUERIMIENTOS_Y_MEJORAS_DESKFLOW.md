# Requerimientos y mejoras del sistema DeskFlow / NexoDesk

## 1. Objetivo general

DeskFlow / NexoDesk es un sistema B2B de mesa de ayuda para empresas pequenas, medianas o grandes que necesitan registrar, asignar, atender y dar seguimiento a tickets de soporte tecnico.

El sistema debe permitir que cada empresa tenga su propia informacion aislada:

- Empresa A ve solo usuarios, tecnicos, tickets, inventario, reportes y configuracion de Empresa A.
- Empresa B ve solo usuarios, tecnicos, tickets, inventario, reportes y configuracion de Empresa B.
- Ninguna empresa debe ver, modificar, asignar o consultar informacion de otra empresa.

Este aislamiento se maneja por `company_id`, funcionando como una rama independiente de datos para cada empresa registrada.

## 2. Roles del sistema

### Administrador

El administrador controla la operacion completa de la empresa dentro del sistema.

Requerimientos cubiertos:

- Dashboard general con estadisticas del servicio.
- Gestion unificada de cuentas: administradores, tecnicos y usuarios.
- Filtros por rol, estado, nombre, correo y area.
- Creacion, edicion, activacion y desactivacion de cuentas.
- Gestion de tecnicos registrados.
- Gestion de usuarios finales.
- Gestion de inventario.
- Edicion de equipos del inventario.
- Gestion de areas de la empresa.
- Configuracion de datos de empresa.
- Configuracion de logo.
- Configuracion de colores de marca.
- Configuracion de modo oscuro o modo claro.
- Revision de tickets pendientes.
- Aprobacion de tickets.
- Rechazo de tickets con comentario obligatorio.
- Asignacion o reasignacion manual de tickets a tecnicos.
- Definicion manual de tiempo de espera SLA al asignar.
- Cambio de estado de tickets.
- Visualizacion de comentarios, historial y evidencias.
- Reportes por estado, categoria, area, tecnico y tiempos.
- Control visual de tickets vencidos por SLA.
- Auditoria basica de acciones importantes.

### Tecnico

El tecnico atiende solicitudes asignadas y puede levantar reportes tecnicos.

Requerimientos cubiertos:

- Dashboard del tecnico.
- Vista de "Mis ticket".
- Lista de tickets asignados.
- Vista de tickets nuevos sin asignar cuando aplique.
- Detalle de ticket con datos del solicitante.
- Actualizacion de estado.
- Comentarios tecnicos.
- Notas internas.
- Rechazo o no realizacion con comentario obligatorio cuando el ticket le pertenece.
- Creacion de tickets desde su rol.
- Adjuntar imagenes al crear ticket.
- Consulta de inventario.
- Reporte de equipo desde inventario.
- Relacionar equipo con ticket.
- Agenda de atencion con vencimientos SLA.
- Historial de soluciones.
- Visualizacion de evidencias adjuntas.

### Usuario

El usuario final solo debe tener un flujo simple para solicitar ayuda y consultar sus tickets.

Requerimientos cubiertos:

- Inicio directo en panel informativo.
- Acceso al formulario de creacion de ticket desde su navegacion.
- Formulario simple de solicitud.
- Seleccion de codigo de equipo.
- Seleccion de area desde lista.
- Telefono.
- Tipo de solicitud:
  - Incidente.
  - Requerimiento.
  - Acceso.
  - Mantenimiento.
  - Consulta.
  - Cambio.
- Descripcion del problema.
- Adjuntar imagenes de evidencia al crear ticket.
- Pantalla de estado del ticket creado.
- Indicador cuando aun no hay tecnico asignado.
- Visualizacion del tecnico asignado cuando exista.
- Comentarios de seguimiento.
- Panel informativo sencillo.
- Historial de tickets propios.
- Cierre de sesion.

## 3. Requerimientos funcionales actuales

### Registro B2B de empresa

Requerimientos cubiertos:

- Registro general de empresa.
- Nombre de empresa.
- Razon social.
- Nombre comercial.
- Tipo de empresa.
- Logo de empresa.
- Colores de marca.
- Administrador inicial.
- Tecnicos iniciales.
- Creacion automatica de empresa aislada.
- Creacion automatica de usuarios ligados a esa empresa.
- Login general para todos los roles.

### Multiempresa

Requerimientos cubiertos:

- Separacion de datos por empresa.
- Usuarios asociados a una empresa.
- Tecnicos asociados a una empresa.
- Tickets asociados a una empresa.
- Inventario asociado a una empresa.
- Areas asociadas a una empresa.
- Reportes asociados a una empresa.
- Configuracion propia por empresa.
- Validacion de acceso al abrir tickets por URL.
- Prueba real realizada con una empresa nueva para confirmar que no se mezclan datos.

### Tickets

Requerimientos cubiertos:

- Creacion de tickets por usuarios.
- Creacion de tickets por tecnicos.
- Codigo automatico de ticket.
- Estado inicial pendiente de aprobacion.
- Aprobacion por administrador.
- Rechazo por administrador.
- Rechazo o no realizacion por tecnico asignado.
- Comentario obligatorio al rechazar.
- Asignacion manual a tecnicos.
- Cambio de estado.
- Estados disponibles:
  - Pendiente de aprobacion.
  - Abierto.
  - Asignado.
  - En proceso.
  - En espera.
  - Escalado.
  - Resuelto.
  - Cerrado.
  - Rechazado.
- Prioridades:
  - Baja.
  - Media.
  - Alta.
  - Critica.
- SLA automatico por prioridad.
- SLA manual al asignar.
- Comentarios de seguimiento.
- Notas internas para personal tecnico/admin.
- Adjuntos de imagenes.
- Galeria de evidencias en el detalle.
- Filtros por estado, prioridad, area, categoria y busqueda.
- Vista de detalle por rol.

### Inventario

Requerimientos cubiertos:

- Registro de equipos.
- Codigo de equipo.
- Nombre.
- Tipo.
- Area.
- Responsable/asignado a.
- Estado.
- Notas.
- Modificacion de equipos por administrador.
- Consulta de equipos por tecnico.
- Reporte de equipo por tecnico.
- Equipo como opcion al crear ticket.
- Equipo relacionado en el detalle del ticket.

### Reportes

Requerimientos cubiertos:

- Total de tickets.
- Tickets activos.
- Tickets vencidos por SLA.
- Tickets resueltos.
- Promedio de resolucion.
- Cumplimiento SLA.
- Graficas de movimiento mensual.
- Indicadores de calidad del servicio.
- Indicador de trazabilidad por comentarios.
- Indicador de asignacion tecnica.
- Indicador de gestion de aprobacion.
- Rendimiento por tecnico.
- Carga de trabajo por tecnico.
- Vencimientos por tecnico.
- Porcentaje de resolucion por tecnico.
- Porcentaje SLA por tecnico.

### Configuracion de empresa

Requerimientos cubiertos:

- Edicion de datos generales.
- Logo.
- Colores personalizados.
- Vista previa de marca.
- Modo oscuro.
- Modo claro.
- Gestion inicial de equipo tecnico desde configuracion.

## 4. Requerimientos extra agregados durante el desarrollo

Estos no estaban necesariamente en el alcance inicial, pero se agregaron para mejorar el sistema:

- Login general con experiencia visual de marca.
- Branding con logo principal.
- Cambio de logo segun empresa iniciada.
- Favicon dinamico segun empresa.
- Registro B2B multiempresa.
- Paleta de dos colores personalizables.
- Vista previa de marca.
- Modo oscuro y modo claro por empresa.
- Formularios con mensajes de error claros.
- Notificaciones de error que duran 20 segundos.
- Conservacion de datos correctos cuando falla una validacion.
- Validaciones contra inyeccion y entradas incorrectas.
- Roles separados: administrador, tecnico y usuario.
- Navegacion separada por rol.
- Usuario limitado a crear tickets, panel informativo e historial.
- Tecnico con agenda, historial de soluciones e inventario.
- Administrador con dashboard, tickets, usuarios, inventario, reportes y configuracion.
- Creacion unificada de cuentas en un solo apartado.
- Filtros de cuentas por rol y estado.
- Tecnico Diego agregado como demo.
- Datos demo de equipos y tickets.
- Aprobacion y rechazo de tickets.
- Comentario obligatorio al rechazar.
- Tiempo de espera SLA al asignar.
- Adjuntos de imagenes en tickets.
- Vista de evidencias dentro del ticket.
- Agenda tecnica redisenada.
- Paginacion corregida.
- Prueba real de aislamiento multiempresa.
- Test automatizado de aislamiento multiempresa.

## 5. Ideas tomadas de los ejemplos GLPI y formularios

Los ejemplos muestran muchas funciones de GLPI. No conviene copiar todo porque haria el sistema pesado, pero si se pueden tomar ideas utiles y adaptarlas a DeskFlow / NexoDesk.

### Mejoras recomendadas para aplicar

#### 1. Plantillas de formulario por tipo de solicitud

Inspirado en las pantallas de formularios.

Aplicacion recomendada:

- Crear plantillas para:
  - Incidente.
  - Mantenimiento.
  - Acceso.
  - Cambio.
  - Consulta.
  - Desarrollo o mejora de software, si aplica.
- Cada plantilla puede tener campos propios.
- Ejemplo:
  - Ubicacion.
  - Extension.
  - Objetivo.
  - Descripcion.
  - Criticidad.
  - Evidencias.
  - Requerimientos de seguridad.

Estado actual:

- El sistema ya tiene tipos de solicitud.
- Cada tipo tiene una plantilla configurable por empresa.
- Las plantillas tienen campos dinamicos administrables.

Prioridad sugerida: Alta.

#### 2. Reglas de asignacion automatica

Inspirado en la pantalla de reglas GLPI.

Aplicacion recomendada:

- Si el area es Soporte, asignar a tecnico de Soporte.
- Si la categoria es Redes, asignar a tecnico de Redes.
- Si la prioridad es Critica, asignar SLA corto.
- Si el equipo pertenece a un area, sugerir tecnico del area.

Estado actual:

- La asignacion manual ya existe.
- Falta motor simple de reglas.

Prioridad sugerida: Alta.

#### 3. Flujo de aprobaciones

Inspirado en GLPI y los formularios con validadores.

Aplicacion recomendada:

- Mantener aprobacion del administrador.
- Agregar aprobadores por area si la empresa lo desea.
- Mostrar una bandeja de "pendientes por aprobar".
- Registrar quien aprobo, quien rechazo y comentario.

Estado actual:

- Ya existe aprobacion y rechazo por administrador.
- Ya existe bandeja dedicada de aprobaciones.

Prioridad sugerida: Media-alta.

#### 4. Linea de tiempo mas completa

Inspirado en el detalle de ticket GLPI.

Aplicacion recomendada:

- Mostrar eventos del ticket:
  - Creado.
  - Aprobado.
  - Asignado.
  - Comentado.
  - Estado cambiado.
  - Rechazado.
  - Resuelto.
- Separar comentarios publicos, notas internas y eventos automaticos.

Estado actual:

- Ya existen comentarios y auditoria.
- Falta una linea de tiempo visual unificada.

Prioridad sugerida: Media.

#### 5. Encuesta de satisfaccion

Inspirado en GLPI.

Aplicacion recomendada:

- Al cerrar un ticket, permitir al usuario calificar:
  - 1 a 5 estrellas.
  - Comentario opcional.
- Reporte por tecnico y por area.

Estado actual:

- Ya existe encuesta de satisfaccion al validar la solucion.
- La calificacion cierra automaticamente el ticket cuando estaba resuelto.
- La calificacion aparece en reportes.

Prioridad sugerida: Media.

#### 6. Base de conocimiento / soluciones

Inspirado en GLPI.

Aplicacion recomendada:

- Convertir soluciones de tickets cerrados en articulos internos.
- El tecnico puede consultar soluciones anteriores.
- El admin puede aprobar articulos visibles para usuarios.

Estado actual:

- Tecnico ya tiene historial de soluciones.
- Falta base de conocimiento formal.

Prioridad sugerida: Media.

#### 7. Tablas mas potentes para listados

Inspirado en listados GLPI.

Aplicacion recomendada:

- Columnas ordenables.
- Filtros guardados.
- Exportar reportes.
- Busqueda avanzada.
- Selector de cantidad por pagina.

Estado actual:

- Ya existen filtros basicos, paginacion y filtros guardados por usuario.

Prioridad sugerida: Media.

#### 8. Dashboard con graficas

Inspirado en los tableros GLPI.

Aplicacion recomendada:

- Graficas de tickets por mes.
- Tickets por estado.
- Tickets por area.
- Tickets vencidos.
- Tickets cerrados.
- Ranking por tecnico.

Estado actual:

- Ya hay metricas, tablas y graficas reales por mes en el dashboard.

Prioridad sugerida: Media.

#### 9. Importar y exportar inventario

Inspirado en GLPI.

Aplicacion recomendada:

- Importar equipos desde CSV.
- Exportar inventario.
- Exportar tickets.
- Exportar reportes.

Estado actual:

- Inventario manual ya existe.
- Importacion desde CSV ya existe.

Prioridad sugerida: Baja-media.

#### 10. Entidades, sedes o sucursales

Inspirado en GLPI.

Aplicacion recomendada:

- Manejar sucursales por empresa.
- Asociar usuarios, tecnicos, inventario y tickets a una sucursal.
- Mantener aislamiento por empresa.

Estado actual:

- Hay areas.
- Falta modelo formal de sucursales.

Prioridad sugerida: Media.

## 6. Funciones de GLPI que no conviene copiar ahora

Estas funciones son potentes, pero pueden hacer el proyecto demasiado pesado para el alcance actual:

- Plugins avanzados.
- Directorio LDAP.
- Reglas complejas de importacion.
- Perfiles demasiado granulares.
- Entidades en arbol muy profundo.
- Kanban global avanzado.
- Gestion completa de proyectos.
- Contratos y costos.
- Activos con demasiados campos tecnicos.
- Inventario automatico de hardware.

Recomendacion:

Mantener el sistema mas simple, bonito y facil de usar. Tomar solo lo que ayude al flujo de tickets B2B.

## 7. Requerimientos no funcionales

### Seguridad

- Validar todos los campos.
- Limitar archivos a imagenes seguras.
- Evitar inyeccion en formularios.
- Hashear contrasenas.
- Separar datos por empresa.
- Bloquear acceso a tickets de otra empresa.
- Bloquear inventario de otra empresa.
- Bloquear usuarios de otra empresa.
- Mostrar errores claros.

### Usabilidad

- Formularios simples.
- Lenguaje entendible para usuarios no tecnicos.
- Estados claros.
- Prioridades con texto explicativo.
- Interfaz por rol.
- Navegacion ordenada.
- Modo oscuro y claro.
- Logo y colores por empresa.

### Diseno visual

- No usar tarjetas torcidas o desalineadas.
- No meter tarjetas dentro de tarjetas sin necesidad.
- Usar grillas estables.
- Mantener bordes de 8px.
- Evitar textos que se corten.
- Mantener buen contraste en modo oscuro.
- Usar tablas cuando haya muchos datos.
- Usar tarjetas solo para elementos repetidos o resumenes.
- Revisar responsive en pantallas pequenas.

### Mantenibilidad

- Mantener modulos separados.
- Evitar mezclar usuarios, tecnicos e inventario fuera de sus vistas.
- Mantener controladores con filtros por empresa.
- Documentar nuevos requerimientos.
- Agregar pruebas cuando se toque multiempresa.

## 8. Alcance recomendado para la siguiente fase

### Prioridad alta

1. Motor simple de reglas de asignacion.
2. Linea de tiempo completa del ticket.
3. Reglas automaticas de prioridad/SLA.
4. Aprobadores por area.
5. Notificaciones por correo.

### Prioridad media

1. Base de conocimiento.
2. Exportacion de reportes.
3. Sucursales por empresa.
4. Observadores/watchers en tickets.
5. Catalogo de servicios administrable por empresa.

### Prioridad baja

1. Kanban.
2. Directorios externos.
3. Gestion avanzada de costos.
4. Plugins.
5. Inventario automatico de hardware.

## 9. Resumen del estado actual

El sistema ya cubre el nucleo principal:

- Multiempresa.
- Roles separados.
- Tickets.
- Aprobacion.
- Asignacion.
- SLA.
- Inventario.
- Reportes.
- Adjuntos.
- Agenda tecnica.
- Historial.
- Configuracion de marca.
- Modo oscuro/claro.
- Validaciones.
- Aislamiento de datos.
- Plantillas dinamicas.
- Encuesta de satisfaccion.
- Filtros guardados.
- Aprobaciones dedicadas.
- Tareas de calendario tecnico.

Lo que mas valor agregaria ahora no es copiar GLPI completo, sino aplicar tres ideas bien escogidas:

1. Reglas simples de asignacion y SLA.
2. Linea de tiempo visual con aprobaciones, comentarios, evidencias y estados.
3. Base de conocimiento para convertir soluciones en articulos reutilizables.

Con eso el sistema se mantiene facil de usar, bonito, ordenado y mas profesional sin volverse pesado.

## 10. Listado solicitado

### 10.1 Requisitos cumplidos

- RF-01 Registro B2B de empresa.
- RF-02 Login general para todos los roles.
- RF-03 Aislamiento multiempresa por `company_id`.
- RF-04 Rol administrador.
- RF-05 Rol tecnico.
- RF-06 Rol usuario.
- RF-07 Dashboard administrador.
- RF-08 Dashboard tecnico.
- RF-09 Panel informativo usuario.
- RF-10 Crear ticket desde usuario.
- RF-11 Crear ticket desde tecnico.
- RF-12 Asunto del ticket al crearlo.
- RF-13 Catalogo visual de tipo de solicitud.
- RF-14 Seleccion de area desde lista.
- RF-15 Seleccion opcional de equipo del inventario.
- RF-16 Telefono en ticket.
- RF-17 Descripcion del problema.
- RF-18 Criticidad/prioridad seleccionable.
- RF-19 Adjuntar imagenes de evidencia.
- RF-20 Vista de evidencias en detalle de ticket.
- RF-21 Codigo automatico de ticket.
- RF-22 Estado pendiente de aprobacion.
- RF-23 Aprobacion de ticket por administrador.
- RF-24 Rechazo de ticket por administrador con motivo.
- RF-25 Rechazo/no realizado por tecnico asignado con motivo.
- RF-26 Asignacion manual de tecnico.
- RF-27 Tiempo de espera SLA al asignar.
- RF-28 Cambio de estado de ticket.
- RF-29 Comentarios de seguimiento.
- RF-30 Notas internas para tecnico/admin.
- RF-31 Vista de detalle para usuario.
- RF-32 Vista de detalle para tecnico/admin.
- RF-33 Cola de tickets con metricas superiores.
- RF-34 Filtros de tickets por estado.
- RF-35 Filtros de tickets por prioridad.
- RF-36 Filtros de tickets por area.
- RF-37 Busqueda por codigo o asunto.
- RF-38 Gestion unificada de cuentas.
- RF-39 Crear administradores, tecnicos y usuarios.
- RF-40 Editar cuentas.
- RF-41 Activar/desactivar cuentas.
- RF-42 Filtros de cuentas.
- RF-43 Inventario de equipos.
- RF-44 Crear equipos.
- RF-45 Editar equipos.
- RF-46 Tecnico consulta inventario.
- RF-47 Tecnico reporta equipo desde inventario.
- RF-48 Reportes de rendimiento tecnico.
- RF-49 Grafica mensual de tickets.
- RF-50 Indicadores de cumplimiento SLA.
- RF-51 Indicadores de calidad, trazabilidad, asignacion y aprobacion.
- RF-52 Configuracion de empresa.
- RF-53 Logo por empresa.
- RF-54 Colores personalizados por empresa.
- RF-55 Vista previa de marca.
- RF-56 Modo oscuro/claro por empresa.
- RF-57 Agenda de atencion del tecnico.
- RF-58 Historial de soluciones del tecnico.
- RF-59 Validaciones de formularios.
- RF-60 Mensajes de error entendibles.
- RF-61 Prueba real de aislamiento multiempresa.
- RF-62 Encuesta de satisfaccion al validar solucion.
- RF-63 Cierre automatico despues de calificacion del usuario.
- RF-64 Plantillas configurables por tipo de solicitud.
- RF-65 Campos dinamicos por plantilla.
- RF-66 Bandeja dedicada de aprobaciones.
- RF-67 Graficas reales en dashboard administrador.
- RF-68 Importacion de inventario desde CSV.
- RF-69 Filtros guardados por usuario.
- RF-70 Calificacion del servicio visible en reportes.
- RF-71 Relacionar tickets duplicados o vinculados.
- RF-72 Calendario tecnico con tareas manuales programadas.

### 10.2 Requisitos que faltan por cumplir

- RF-P02 Base de conocimiento formal.
- RF-P05 Reglas automaticas de asignacion.
- RF-P06 Reglas automaticas de prioridad/SLA.
- RF-P09 Exportacion de reportes.
- RF-P11 Sucursales o sedes por empresa.
- RF-P13 Notificaciones por correo.
- RF-P17 Vista de problemas/cambios separada de tickets.
- RF-P18 Aprobadores por area o grupo.
- RF-P19 Observadores/watchers en tickets.
- RF-P20 Catalogo de servicios administrable por empresa.

### 10.3 Nuevos RF agregados

- NRF-01 Registro multiempresa B2B.
- NRF-02 Branding por empresa.
- NRF-03 Favicon dinamico por empresa.
- NRF-04 Paleta de dos colores por empresa.
- NRF-05 Modo claro/oscuro configurable.
- NRF-06 Usuario final limitado a crear ticket, panel e historial.
- NRF-07 Tecnico puede crear tickets.
- NRF-08 Tecnico tiene agenda de atencion.
- NRF-09 Tecnico tiene historial de soluciones.
- NRF-10 Tecnico puede reportar equipo desde inventario.
- NRF-11 Admin aprueba tickets.
- NRF-12 Admin rechaza tickets con motivo.
- NRF-13 Tecnico asignado puede rechazar/no realizar con motivo.
- NRF-14 SLA manual al asignar.
- NRF-15 Imagenes adjuntas en tickets.
- NRF-16 Vista de evidencias adjuntas.
- NRF-17 Cola de tickets con metricas tipo mesa de trabajo.
- NRF-18 Formulario de ticket tipo catalogo visual.
- NRF-19 Asunto obligatorio al crear ticket.
- NRF-20 Criticidad seleccionable al crear ticket.
- NRF-21 Barra de acciones del detalle: seguimiento, evidencias, aprobacion y solucion.
- NRF-22 Prueba automatizada de aislamiento multiempresa.
- NRF-23 Mensajes de error con duracion visual.
- NRF-24 Conservacion de datos correctos despues de errores.
- NRF-25 Usuario inicia en panel informativo.
- NRF-26 Reportes administrativos de rendimiento tecnico y calidad.
- NRF-27 Encuesta CSAT con cierre automatico al validar solucion.
- NRF-28 Plantillas y campos dinamicos administrables.
- NRF-29 Bandeja de aprobaciones separada.
- NRF-30 Importacion CSV de inventario por empresa.
- NRF-31 Filtros guardados por usuario.
- NRF-32 Tickets relacionados, duplicados o bloqueantes.
- NRF-33 Tareas manuales en calendario tecnico.

### 10.4 Mejoras investigadas

- MI-01 Colas de trabajo configurables para agentes.
- MI-02 Catalogo de servicios con formularios especificos.
- MI-03 Formularios con campos condicionales.
- MI-04 Plantillas para tickets.
- MI-05 Automatizaciones para reducir tareas repetitivas.
- MI-06 Reglas de negocio para modificar estado, categoria, prioridad o asignado.
- MI-07 SLA visible en vistas y reportes.
- MI-08 Reportes de cumplimiento SLA.
- MI-09 Aprobaciones por usuario, grupo o porcentaje minimo.
- MI-10 Adjuntar documentos durante aprobaciones.
- MI-11 Base de conocimiento para usuarios y tecnicos.
- MI-12 Encuesta CSAT al final de la atencion.
- MI-13 Reportes de satisfaccion por tecnico.
- MI-14 Dashboard con graficas por estado, mes, area y tecnico.
- MI-15 Relacionar tickets con activos.
- MI-16 Crear problemas o cambios desde formularios cuando aplique.
- MI-17 Historial/linea de tiempo del ticket.
- MI-18 Observadores o participantes adicionales.
- MI-19 Importacion/exportacion de datos.
- MI-20 Notificaciones por correo.

### 10.5 Fuentes de investigacion

- Jira Service Management: colas, formularios, flujos, automatizacion, SLA, activos, base de conocimiento e incidentes.
  - https://support.atlassian.com/jira-service-management-cloud/docs/get-to-know-the-main-jira-service-management-features/
- Zendesk: uso de SLA en vistas, automatizaciones y reportes.
  - https://support.zendesk.com/hc/en-us/articles/5604663490458-Using-SLA-policies
- GLPI: aprobaciones en tickets o cambios.
  - https://glpi-user-documentation.readthedocs.io/fr/latest/tabs/approvals.html
- GLPI: reglas de negocio para tickets.
  - https://help.glpi-project.org/documentation/modules/administration/rules/ticketbusinessrules
- GLPI: formularios, condiciones, aprobaciones, actores, niveles de servicio y elementos asociados.
  - https://help.glpi-project.org/documentation/modules/administration/forms
- GLPI: plantillas, categorias, reglas, enlaces entre tickets y SLA.
  - https://help.glpi-project.org/documentation/modules/assistance/tickets/ticketadvanced
- Freshdesk: encuesta CSAT y analitica de satisfaccion.
  - https://support.freshdesk.com/support/solutions/articles/50000000031-customer-satisfaction-survey-report-in-analytics
