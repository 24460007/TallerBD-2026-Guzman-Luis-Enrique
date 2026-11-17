## TallerBD-2026-Guzman-Luis-Enrique  

Proyecto Final de la materia TBDD  

Luis Enrique Guzman Contreras  

24460007  

Sergio Viera  


## Propósito de la Aplicación
Este Sistema de base de datos relacional fue desarrollado en el motor **MariaDB** y lo grafico en **Heidi** el cual lo instale para mayor comodidad, entonces este sistema funciona para gestionar y controlar (sobretodo esto,ya que el cliente solo contaba con un excel ) el inventario, préstamo y devolución de aparatos tecnológicos. Permite llevar un control de qué equipo se entrega, a qué solicitante, qué encargado autoriza la salida y recepción, y en qué condición física se encuentra cada dispositivo, manteniendo el historial completo de movimientos, además de las fechas 

## Modelo de Datos (`proyectoP`)
La base de datos utiliza el motor **InnoDB**(el cual investigando me fue recomendada escribirlo ya que en versiones actuales ya viene incluida) y está normalizada en **5 tablas** relacionadas mediante claves primarias y foráneas (`ON UPDATE CASCADE`, `ON DELETE RESTRICT` el cual tambien fue sugerido escribir para que se actualizen las ID y no se borren los registrs):

##Tablas

* **`categorias`**: Aquí encontramos los tipos de equipo (cómputo, proyección, audio/video, redes) para normalizar el inventario.
* **`encargados`**: Personal autorizado para gestionar préstamos y devoluciones, con control de roles (`administrador` / `consulta` por el momento).
* **`solicitantes`**: Personal (docentes o administrativos) que solicita equipos en préstamo.
* **`equipos`**:Inventario de dispositivos identificados por `numero_inventario` y `numero_serie` únicos, registrando su `condicion_actual` y `disponibilidad`.
* **`prestamos`**: Tabla que registra cada préstamo y devolución, enlazando el equipo, el solicitante, el encargado de entrega y el encargado de recepción, junto con las fechas y observaciones físicas.

### Relaciones Principales
* `categorias` (1:N) `equipos`
* `equipos` (1:N) `prestamos`
* `solicitantes` (1:N) `prestamos`
* `encargados` (1:N) `prestamos` *(entrega y recepción)*
