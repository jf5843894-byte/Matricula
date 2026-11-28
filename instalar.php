<?php
// Instala (o REINICIA) los datos de demostración. Uso: php instalar.php
if(PHP_SAPI!=='cli')exit;
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$c=require __DIR__.'/config.php';$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['db']);$db->set_charset('utf8mb4');
$db->query("DROP TABLE IF EXISTS inscritos");$db->query("DROP TABLE IF EXISTS oferta");
$db->query("CREATE TABLE oferta(id INT AUTO_INCREMENT PRIMARY KEY,curso VARCHAR(10),nombre VARCHAR(80),creditos TINYINT,seccion VARCHAR(4),docente VARCHAR(40),dia TINYINT,ini TINYINT,fin TINYINT,cupo INT,vacantes INT,carrera VARCHAR(4),ciclo TINYINT,KEY k_car(carrera,ciclo))");
$db->query("CREATE TABLE inscritos(id INT AUTO_INCREMENT PRIMARY KEY,codigo VARCHAR(12),nombre VARCHAR(100),seccion_id INT,curso VARCHAR(10),servidor VARCHAR(40),carrera VARCHAR(4),ciclo TINYINT,fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY alu_curso(codigo,curso),KEY k_fecha(fecha),KEY k_alu(codigo))");
// Plan de estudios REFERENCIAL de demostración (no es el plan oficial de la UPC). Para agregar ciclos, agregue una línea de 10 cursos.
$P=['ISI'=>['SI',[
'Matemática Básica|Comunicación y Redacción|Introducción a la Ingeniería|Lógica de Programación|Fundamentos de Computación|Química General|Metodología de Estudio|Ética y Ciudadanía|Taller de Herramientas Digitales|Inglés 1',
'Cálculo 1|Física I|Programación Orientada a Objetos|Matemática Discreta|Introducción a los Sistemas de Información|Contabilidad Básica|Taller de Comunicación|Gestión de Procesos|Inglés 2|Realidad Nacional',
'Cálculo 2|Física II|Estructuras de Datos|Matemática Computacional|Estadística Descriptiva|Modelado de Procesos de Negocio|Gestión de Proyectos TI|Economía para Ingenieros|Inglés 3|Taller de Liderazgo',
'Arquitectura de Computadoras y Sistemas Operativos|Álgebra Lineal|Estadística Inferencial|Base de Datos|Ingeniería de Requisitos|HCI for UX Design|Análisis de Algoritmos|Costos y Presupuestos|Inglés 4|Investigación Académica',
'Redes de Computadoras|Ingeniería de Software|Base de Datos Avanzada|Arquitectura Empresarial|Investigación de Operaciones|Desarrollo Web|Gestión de Servicios TI|Finanzas Corporativas|Inglés 5|Seminario de Tesis 1',
'Seguridad de la Información|Computación en la Nube|Inteligencia de Negocios|Desarrollo de Aplicaciones Móviles|Gestión de la Calidad de Software|Auditoría de Sistemas|Analítica de Datos|Gestión del Talento|Inglés 6|Seminario de Tesis 2']],
'ISW'=>['SW',[
'Matemática Básica|Comunicación y Redacción|Introducción a la Ingeniería de Software|Lógica de Programación|Fundamentos de Computación|Física General|Metodología de Estudio|Ética y Ciudadanía|Taller de Herramientas Digitales|Inglés 1',
'Cálculo 1|Programación Orientada a Objetos|Matemática Discreta|Álgebra Lineal|Arquitectura de Computadoras|Fundamentos de Ingeniería de Software|Taller de Comunicación|Diseño de Interfaces|Inglés 2|Realidad Nacional',
'Cálculo 2|Estructuras de Datos|Física II|Estadística para Software|Sistemas Operativos|Ingeniería de Requisitos|Base de Datos|Desarrollo Web Frontend|Inglés 3|Taller de Liderazgo',
'Algoritmos Avanzados|Diseño de Software|Base de Datos Avanzada|Desarrollo Web Backend|Redes de Computadoras|Pruebas de Software|HCI for UX Design|Gestión de Proyectos de Software|Inglés 4|Investigación Académica',
'Arquitectura de Software|Desarrollo de Aplicaciones Móviles|Computación en la Nube|Calidad de Software|Inteligencia Artificial|Seguridad de Aplicaciones|DevOps e Integración Continua|Emprendimiento Tecnológico|Inglés 5|Seminario de Tesis 1',
'Aprendizaje Automático|Sistemas Distribuidos|Microservicios|Ingeniería de Datos|Gestión de la Configuración|Ética Profesional en TI|Metodologías Ágiles|Costos de Software|Inglés 6|Seminario de Tesis 2']]];
$CR=[4,4,4,3,3,3,3,3,2,2];$SL=[];foreach([8,10,14,16]as$h)foreach([1,2,3,4,5]as$d)$SL[]=[$d,$h];
$DO=['Dr. R. Castillo','Dra. M. Torres','Mg. L. Prado','Dr. J. Ríos','Mg. P. Vega','Dra. E. Nava','Ing. M. Vega','Mg. S. Quispe'];
$st=$db->prepare("INSERT INTO oferta(curso,nombre,creditos,seccion,docente,dia,ini,fin,cupo,vacantes,carrera,ciclo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
foreach($P as $ca=>[$px,$ciclos])foreach($ciclos as $ci=>$lista)foreach(explode('|',$lista) as $i=>$nom){
 $cod=$nom==='Arquitectura de Computadoras y Sistemas Operativos'?'1ASI0758':$px.($ci+1).sprintf('%02d',$i+1);$cr=$CR[$i];$cl=$ci+1;
 for($s=0;$s<2;$s++){[$dia,$ini]=$SL[($i*3+$s*7+$ci*5+($ca==='ISW'?2:0))%20];$fin=$ini+2;$sec=(string)($s+1);$doc=$DO[($i+$s+$ci)%8];
  $cupo=($ca==='ISI'&&$ci==0&&$i==0&&$s==1)?3:(($ca==='ISI'&&$ci==0&&$i==1&&$s==1)?0:35);
  $st->bind_param('ssissiiiiisi',$cod,$nom,$cr,$sec,$doc,$dia,$ini,$fin,$cupo,$cupo,$ca,$cl);$st->execute();}}
echo "Listo: ".$db->query("SELECT COUNT(*) n FROM oferta")->fetch_assoc()['n']." secciones de ".$db->query("SELECT COUNT(DISTINCT curso) n FROM oferta")->fetch_assoc()['n']." cursos (2 carreras x 6 ciclos x 10 cursos)\n";
