# DAW - Ejercicios y proyectos

Repositorio de ejercicios y proyectos del ciclo **Desarrollo de Aplicaciones Web (DAW)**.

## Estructura

- 1-modulos/dwec/ - Cliente (JavaScript, DOM, juegos, examenes)
- 1-modulos/dwes/ - Servidor (PHP, MySQL, Aerolinea, portal de citas, peluqueria)
- 1-modulos/diw/ - Diseno de interfaces (HTML/CSS)
- 1-modulos/bbdd/ - Bases de datos (SQL)
- 2-proyectos/ - Proyectos integrados (DinoCards, tienda, web-docker, etc.)
- scripts/ - Scripts de utilidad (subida a GitHub)
- docs/ - Documentacion y capturas

## Como subir cambios

Doble clic en scripts/subir-daw.bat (o desde terminal):

`at
scripts\subir-daw.bat
`

El script hace git add -A, crea commit (fecha/hora por defecto) y hace git push a daw/main.

## Nota

Los archivos AccesoDatos.php y .env estan excluidos por .gitignore. Usa una copia local con tus credenciales.
