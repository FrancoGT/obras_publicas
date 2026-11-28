<h2>REGISTRO DE LOS CLIENTES</h2>
 
<p><span class="error">* required field.</span></p>
<form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>
	 Nombre del Usuario: <input type="text" placeholder="Ingrese su nombre " name="nombre"><span class="error">* <?php echo $nameErr;?></span>
	E-mail: <input type="text" placeholder="Ingrese su correo electronico" name="email"><span class="error">* <?php echo $emailErr;?></span>
	 Username: <input type="text" placeholder="Ingrese su usuario" name="username"><span class="error">* <?php echo $emailErr;?></span>
	Contrase&ntilde;a: <input type="password" placeholder="Ingrese su password" name="password1"><span class="error">* <?php echo $contraErr;?></span>
	Confirmar Contrase&ntilde;a: <input type="password" placeholder="Confirme su contrase&ntilde;a" name="password2"><span class="error">* <?php echo $contraErr;?></span>
	
	<a href="https://www.facebook.com">Registrarse con Facebook</a>
	<br><br>
	<a href="https://outlook.live.com">Registrarse con su correo electronico</a>
	<input type="radio" name="gender" value="female">Acepto las condiciones para registrarme
	<span class="error">* <?php echo $genderErr;?></span>
	<br><br>
	<input type="submit" name="registrar" value="Registrar">
	<input type="reset" value="Restablecer"/> </td> </tr>
	<p class="regtext">Ya tienes una cuenta? <br>
	<a href="login_comida.html" >Iniciar sesion!</a>!</p>


	</form>
