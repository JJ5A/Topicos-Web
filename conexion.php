<?
class classBD
{  var $conexion;
  var $registros;
  var $error;
  var $numRegistros;
  var $numeCampos;

public function haceConexion($serv,$user,$pwd,$bd)
{$this->conexion=mysqli_connect($serv,$user,$pwd,$bd);}
public function cerrConexion()
{  mysqli_close($this->conexion);}
public function setTipo($tipo)
{ $resu="text";
  switch ($tipo) {
    case 10 : $resu="date"; break;
    case 12 : $resu="datetime-local"; break;
  } 
  return $resu;
}
public function getNombreCampo($posicion)
{  return mysqli_fetch_field_direct($this->registros,$posicion)->name;}

public function getTipoCampo($posicion)
{  return mysqli_fetch_field_direct($this->registros,$posicion)->type;}
function createCampoRadio($campo,$labels)
{
  $html='<div class="container">';
  $ancho=(int)(12/count($labels));
  foreach ($labels as $key => $value) {
   $html.='<label class="col-'.$ancho.'" >'.$key.' <input type="radio"  name="'.$campo.'" value="'.$value.'"> </label>';
  }

  $html.='</div>';
  return $html;
}
public function getFlagsCampo($posicion)
{  return mysqli_fetch_field_direct($this->registros,$posicion)->flags;}

public function query($consulta)
{  // select  
  $this->haceConexion("localhost","root","1234","sakila");
  $this->registros=mysqli_query($this->conexion,$consulta);
  $this->numeCampos=mysqli_num_fields($this->registros);
  $this->numRegistros=mysqli_num_rows($this->registros);
  $this->cerrConexion();
}
public function retrive1($consulta)
{  // select  
  $this->haceConexion("localhost","root","1234","root");
  $this->registros=mysqli_query($this->conexion,$consulta);
  $this->numeCampos=mysqli_num_fields($this->registros);
  $this->numRegistros=mysqli_num_rows($this->registros);
  $this->cerrConexion();
  return mysqli_fetch_object($this->registros);
}
// public function queryIDU($consulta)
// {  // select  
//   $this->haceConexion("localhost","bitacora","1234","bitacora");
//   $this->registros=mysqli_query($this->conexion,$consulta);
//   $this->cerrConexion();
// }
public function listSimple($consulta) 
{
    $this->query($consulta);
    
    if ($this->numRegistros == 0) {
        return '<div class="alert">No hay registros para mostrar</div>';
    }

    $html = '';
    while ($row = mysqli_fetch_array($this->registros)) {
        // Solo mostrar columnas no numéricas
        foreach ($row as $key => $valor) {
            if (!is_numeric($key)) {
                $html .= $valor;
            }
        }
    }

    return $html;
}
	

} // aqui termina la claseBD
$oBD=new classBD();
?>