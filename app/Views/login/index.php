<!DOCTYPE html>
<!-- Template by quackit.com -->
<html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title>Ciber Delicias</title>
        <link rel="stylesheet" href="<?php echo base_url()?>assets/css/styles.css"> 
        <script src="<?php echo base_url()?>assets/js/jquery-3.1.1.min.js" type="text/javascript">
            $(window).scroll(function() 
            {
                if ($(this).scrollTop() > 1)
                {  
                    $('#header').addClass("sticky");
                }
                else
                {
                    $('#header').removeClass("sticky");
                }
            });
        </script>     
        <script type="text/javascript">
            var txt = " Ciber Delicias "; var espera = 140; var refresco = null;
            function rotulo_title()   //MUEVE NOMBRE
            {
                document.title = txt;
                txt = txt.substring(1, txt.length) + txt.charAt(0);
                refresco = setTimeout("rotulo_title()", espera);
            }
            rotulo_title();
        </script>  
       
    </head>
    <body>
        <header id="header" background="#FFCC99" height="80px">
            <div class="innertube">
                <div align="left"><img src="<?php echo base_url();?>assets/img/ciber_delicias_logo.jpg" ></div>
            </div>
        </header>
        <center>
            <title>Menu Desplegable</title>
   
        <header id="header">
            <nav role='navigation'> <!-- Aqui estamos iniciando la nueva etiqueta nav -->
                <ul class="nav">
                    <li><a href="">Inicio</a>
                    <ul>
                        </a></li><li><a href="historia.html">Sobre Nosotros</a></li>

                    </ul>
                    <li><a href="">Servicios</a>
                        <ul>
                            <li><a href="resgistro_empresa.html">Eres Empresa, contactanos!</a></li>
                        </ul>
                    <li><a href="">Bembos</a>
                        <ul>
                            <li><a href="http://www.bembos.com.pe/promociones-online/">Promociones</a></li>
                            <li><a href="http://www.bembos.com.pe/">Visita nuestra Pagina</a></li>
                        </ul>
                    <li><a href="">Mac Donald's</a>
                        <ul>
                            <li><a href="http://www.mcdonalds.com.pe/">Visita nuestra Pagina</a></li>
                        </ul>
                    <li><a href="">KFC</a>
                        <ul>
                            <li><a href="http://www.kfc.com.pe/es/contenido.php?20/promociones/promociones.html">Promociones</a></li>
                            <li><a href="http://www.kfc.com.pe/es/index.php">Visita nuestra Pagina</a></li>
                        </ul>
                    <li><a href="">PizzaHut</a>
                        <ul>
                            <li><a href="https://www.pizzahut.com.pe/Online/Productos/Productos?idCodigo=2">Novedades</a></li>
                            <li><a href="https://www.pizzahut.com.pe/Online/Home/Home">Visita nuestra Pagina</a></li>
                        </ul>
                    <li><a href="">Burger King</a>
                        <ul>
                            <li><a href="http://www.burgerking.com.pe/ofertas-y-promociones">Ofertas y más</a></li>
                            <li><a href="http://www.burgerking.com.pe/">Visita nuestra Pagina</a></li>
                        </ul>
                    </li>
                    <li><a href="">OTTO GRILL</a>
                        <ul>
                            <li><a href="http://www.s2ol.com/ottogrill/">Trabaja con Nosotros</a></li>
                            <li><a href="http://www.ottogrill.com.pe/">Visita nuestra Pagina</a></li>
                        </ul>
                    </li>
                    <li><a href="">Chili's</a>
                        <ul>
                            <li><a href="http://chilis.com.pe/novedades">Novedades</a></li>
                            <li><a href="http://chilis.com.pe/">Visita nuestra Pagina</a></li>
                        </ul>
                    </li>
                    <li><a href="">Pollo Real</a>
                        <ul>
                            <li><a href="http://elpolloreal.com/promociones/">Promociones</a></li>
                            <li><a href="http://elpolloreal.com/">Visita nuestra Pagina</a></li>
                        </ul>
                    </li>
                </ul>
            </nav><!-- Aqui estamos cerrando la nueva etiqueta nav -->
        </header><br><br> 
           
         </center>
  <head>
<script>
    var imagenes=new Array(
        '<?php echo base_url();?>assets/img/bembos.jpg',
        '<?php echo base_url();?>assets/img/burger.jpg',
        '<?php echo base_url();?>assets/img/pizzahut.jpg',
        '<?php echo base_url();?>assets/img/chilis.jpg',
        '<?php echo base_url();?>assets/img/chicken-mcbites.jpg',
        '<?php echo base_url();?>assets/img/otto.jpg',
        '<?php echo base_url();?>assets/img/KFC.jpg',
        '<?php echo base_url();?>assets/img/polloreal.jpg'
    );
 
    /**
    * Funcion para cambiar la imagen
    */
    function rotarImagenes()
    {
        // obtenemos un numero aleatorio entre 0 y la cantidad de imagenes que hay
        var index=Math.floor((Math.random()*imagenes.length));
 
        // cambiamos la imagen
        document.getElementById("imagen").src=imagenes[index];
    }
 
    /**
    * Función que se ejecuta una vez cargada la página
    */
    onload=function()
    {
        // Cargamos una imagen aleatoria
        rotarImagenes();
        // Indicamos que cada 5 segundos cambie la imagen
        setInterval(rotarImagenes,3000);
    }
</script>
</head>
 <body>
<br><br>
<img src="" id="imagen" img alt="full screen background image"/>
<div align="center">	
    <h1> Iniciar Sesi&oacute;n</h1>
    <form class="form-signin" method="POST" action="<?= site_url('login') ?>">
        <br>
    <div class="form-group">
        <input autocomplete="off" type="text" class="form-control" name="username" placeholder="Usuario" autofocus>
        <?= form_error_alert('username') ?>
    </div>
    <br>
    <div class="form-group">
        <input autocomplete="off" type="password" name="password" class="form-control" placeholder="Contraseña">
        <?= form_error_alert('password') ?>
    </div>
    <br>
    <input type="submit" value="Ingresar" />
    <br>
    <a href="#" class="pull-right need-help">  </a><span class="clearfix"></span>
    </form>
    <h3> Si no tienes una cuenta puedes registrarte</h3>
    <input type="submit" value="Registrarse" />
</div>
    <footer id="footer">
    <div class="define">
        <p>CiberDeliciasExpress@2020</p>
        <p>Arequipa-Perú</p>
        <p>Programadores Raros</p>

        <div class="innertube">
            <div align="center"><img src="<?php echo base_url();?>assets/img/ciberUbi.jpg" ></div>
        </div>
            <iframe src="https://www.google.com/maps/embed?pb=!1m17!1m8!1m3!1d1913.7449747042094!2d-71.50627849079713!3d-16.39992478347109!3m2!1i1024!2i768!4f13.1!4m6!3e6!4m0!4m3!3m2!1d-16.400192399999998!2d-71.5064984!5e0!3m2!1ses-419!2spe!4v1480487576293" width="600" height="450" frameborder="0" style="border:0" allowfullscreen></iframe>
    </div>
</footer>
</html>