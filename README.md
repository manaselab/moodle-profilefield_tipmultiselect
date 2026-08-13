# Campo de perfil multiselección (`profilefield_tipmultiselect`)

Tipo de campo de perfil de usuario multiselección cuyas opciones proceden del
catálogo compartido del plugin `local_tipmultiselect`. Permite que un campo de
perfil y un campo de curso ofrezcan exactamente las mismas opciones. No
modifica el núcleo de Moodle ni el tema.

## Qué hace

- Añade el tipo de campo de perfil **Multiselección (opciones compartidas)**.
- Al definir el campo, el administrador elige la **categoría de opciones**
  (gestionada en el plugin `local_tipmultiselect`) que ofrecerá el campo.
- El usuario selecciona una o varias opciones mediante un buscador con
  autocompletado en su perfil.
- Los nombres de las opciones se muestran en el idioma de cada usuario si
  usan la sintaxis del filtro multilenguaje.

## Cómo funciona

- El campo guarda los identificadores de las opciones seleccionadas; los
  nombres viven solo en el catálogo compartido.
- Si una opción se oculta en el catálogo, quienes ya la tenían seleccionada
  la conservan y se sigue mostrando; solo deja de ofrecerse para nuevas
  selecciones.
- La categoría de opciones no se puede cambiar una vez que el campo tiene
  datos guardados, para no invalidar las selecciones existentes.

## Requisitos

- Moodle 4.5 o superior.
- Plugin `local_tipmultiselect` instalado (dependencia obligatoria).

## Instalación

1. Copiar el código en `user/profile/field/tipmultiselect/` (o
   `public/user/profile/field/tipmultiselect/` en sitios Moodle 5.x con
   layout `public/`).
2. Completar la instalación desde **Administración del sitio › Notificaciones**
   (o por línea de comandos: `php admin/cli/upgrade.php --non-interactive`).
3. Purgar las cachés.

## Ajustes

Este plugin no tiene ajustes de administración propios. La configuración se
hace por campo: **Administración del sitio › Usuarios › Campos del perfil de
usuario › Crear un nuevo campo de perfil › Multiselección (opciones
compartidas)**, eligiendo la categoría de opciones.

## Desinstalación

El plugin se desinstala desde **Administración del sitio › Extensiones**.
Moodle elimina los campos de perfil de este tipo y sus datos de usuario
asociados.

## Desarrollo

- Tests: `vendor/bin/phpunit --testsuite profilefield_tipmultiselect_testsuite`.
- El valor se almacena como CSV de identificadores envuelto en comas
  (p. ej. `,3,7,12,`) en `user_info_data.data`.

## Licencia

GNU GPL v3 or later — 2026 3iPunt (contacte@tresipunt.com)
