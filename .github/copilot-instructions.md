Quiero crear una aplication basicamente en php (javascript,css como complementos) que va a implementar un chat box de claude va a ser orientada al derecho en bolivia.
Habra como usuarios un administrador y los usuarios comunes
Los usuarios tendran un espacio personal.
Los usuarios podran realizar busquedas web de doumentos juridicos a traves del chat box,luego habra varias posibilidades:
1 guardarlos en sus favoritos(las direcciones web)
2 transformarlos y guardarlos como documentos en su espacio personal
3 se podran modificar y crear nuevos documentos segun el usuarios

La arquitectura PHP seguira un modelo MVC simple:
carpetas em la raiz
1. app: que contendra carpetas:
Controllers (con AdminController.php,AuthController.php y HomeController.php entre otros),
Core(que tendra archivos Auth.php,Autoloader.php,Config.php,Controller.php,Database.php,
Flash.php,Model.php,Request.php,Response.php,Router.php y Security.php)
Models que contendra los modelos necesarios (importante User Y Role)
y Views con carpetas :admin,auth,home(con dashboard.php), layouts (main.php) y partials (breadcrumb.php,flash.php,navbar.php
y pagination.php)
2.config (con database.php y app.php)
3.public
que contendra assets que a su vez tendra css con app.css y js (con chart-counters.js,datatable-pagination.js
y datatable.js) + .htaccess y index.php

El estilo sera responsive basado en bootstrap importado a traves de un cdn

A nivel usuarios
como roles habra un rol de admin que tendra las operaciones CRUD sobre los otros usuarios normales 
(investigadores)



propon un plan de accion por etapas para dessarollarla y dejame validarlo antes de empezar
si tienes alguna pregunta en relacion a todo lo anterior formulamela antes de 
comenzar a escribir el codigo 