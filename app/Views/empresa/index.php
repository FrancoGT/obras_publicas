<h2>REGISTRO DE LA EMPRESA</h2>
 
<p><span class="error"></span></p>
<form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>
	 Nombre: <input type="text" placeholder="Ingrese su nombre " name="nombre"><span class="error">* <?php echo $nameErr;?></span>
	 Restaurante: <input type="text" placeholder="Ingrese resturante" name="restaurante"><span class="error">* <?php echo $nameErr;?></span>
	 E-mail: <input type="text" placeholder="Ingrese su correo electronico" name="email"><span class="error">* <?php echo $emailErr;?></span>
	 Tel&eacute;fono: <input type="text" placeholder="Ingrese su telefono" name="telefono">
	 <br>
	 <textarea cols="50" rows="5" name="comentario" class="center" placeholder="Comentario"  cospan="2"></textarea>
	
	
	<br><br>
	<input type="radio" name="gender" value="female">Acepto las condiciones para registrarme<span class="error">* <?php echo $genderErr;?></span>
	<br><br>
	<input type="submit" name="enviar_datos" value="Enviar los datos">
	
	<p>Envia tus datos en unmomento nos contactaremos contigo</p>
	<br>
	<p1>Al suscribir tu resturante en nuestra paltaforma podrás disfrutar de todos nuetros beneficios y comerzar a recibir nuevas ventas.</p1>


	</form>