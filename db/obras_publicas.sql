CREATE DATABASE `obras_publicas`;
USE `obras_publicas`;
CREATE TABLE `tbl_users`
(
  `id_user` INT(150) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(150) NOT NULL,
  `password` VARCHAR(150) NOT NULL,
  `tipo` TINYINT(1) NOT NULL,
  `estado_usuario` TINYINT(1) NOT NULL,
  PRIMARY KEY (`id_user`)
);
CREATE TABLE `tbl_persona`
(
  `id_persona` INT(150) NOT NULL AUTO_INCREMENT,
  `documento` VARCHAR(100) NOT NULL,
  `nombres` VARCHAR(100) NOT NULL,
  `apellidos` VARCHAR(100) NOT NULL,
  `direccion` VARCHAR(100) NOT NULL,
  `telefono` VARCHAR(100) NOT NULL,
  `gender` varchar(15) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `edad` VARCHAR(150) NOT NULL,
  PRIMARY KEY (`id_persona`)
);
CREATE TABLE `tbl_clientes`
(
  `id_cliente` INT(150) NOT NULL AUTO_INCREMENT,
  `id_persona` INT(150) NOT NULL,
  `codigo` VARCHAR(150) NOT NULL,
  PRIMARY KEY (`id_cliente`),
  FOREIGN KEY (`id_persona`) REFERENCES tbl_persona(`id_persona`)
);
INSERT INTO `tbl_users` (`id_user`, `username`, `password`, `tipo`, `estado_usuario`) VALUES
(1, 'admin', '21232f297a57a5a743894a0e4a801fc3', 1, 1);
INSERT INTO `tbl_persona` (`id_persona`, `documento`, `nombres`, `apellidos`, `direccion`, `telefono`, `email`, `gender`, `edad`) VALUES
(1, '72703963', 'Franco Javier', 'Gutierrez Tamayo', 'Jose Olaya 121', '932035462', 'francofr8000@gmail.com', 'boy', '26'),
(2, '123', 'Juan', 'Perez', 'Los Portales 310', '959663322', 'jperez@hotmail.com', 'boy', '30'),
(3, '124', 'Jose', 'Diaz', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'boy', '35'),
(4, '125', 'Roberto', 'Diaz', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'boy', '35'),
(5, '126', 'Ruben', 'Peralta', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'boy', '38'),
(6, '127', 'Maria', 'de los Angeles', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'girl', '30'),
(7, '128', 'Arturo', 'Ordoñez', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'boy', '30'),
(8, '129', 'Josefa', 'Lopez', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'girl', '32'),
(9, '130', 'Sandra', 'Ramirez', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'girl', '25'),
(10, '131', 'Pedro', 'Lopez', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'boy', '28'),
(11, '132', 'Juanita', 'Ortega', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'girl', '30'),
(12, '133', 'Marcia', 'Sandoval', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'girl', '45'),
(13, '134', 'Manuel', 'Vega', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'boy', '42'),
(14, '135', 'Ricardo', 'Salas', 'Los Angeles', '959808080', 'jdiaz@hotmail.com', 'boy', '27');
INSERT INTO `tbl_clientes` (`id_cliente`, `id_persona`, `codigo`) VALUES
(1, 2, '1'),
(2, 3, '2'),
(3, 4, '3'),
(4, 5, '4'),
(5, 6, '5'),
(6, 7, '6'),
(7, 8, '7'),
(8, 9, '8'),
(9, 10, '9'),
(10, 11, '10'),
(11, 12, '11'),
(12, 13, '12'),
(13, 14, '13');