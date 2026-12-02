<?php 
require_once("Rest.php");
class Api extends Rest 
{  
	private $_conn = NULL;  
	private $_connCMS = NULL;  
	private $_metodo;  
	private $_argumentos; 
	private $_sbs_no = 7;
	private $_ip_hq = "10.30.66.80";	
	
	public function __construct()
	{  
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: *");
		header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
		header("Allow: GET, POST, PUT, DELETE");
		parent::__construct();  
		//$this->conectarDBOracle();  
		//$this->conectarDBOracleCms("127.0.0.1"); 
		ini_set('max_execution_time', 300);
	} 
	
	private function escribe_log($archivo, $texto)
	{
		$ruta = "C:/Tekappy/Logs/WebClient/";

		// Crear la carpeta si no existe
		if (!is_dir($ruta)) {
			mkdir($ruta, 0777, true);
		}

		$archivoLog = $ruta . date("Ymd") . "_" . $archivo . ".log";

		$ddf = fopen($archivoLog, 'a');

		if ($ddf !== false) {
			fwrite($ddf, "[" . date("r") . "] " . $texto . "\r\n");
			fclose($ddf);
		}
	}

	private function conectarDBOracle() { 
		$db ="(DESCRIPTION=
					(ADDRESS=
					  (PROTOCOL=TCP)
					  (HOST=127.0.0.1)
					  (PORT=1521)
					)
					(CONNECT_DATA=
					  (SERVER=dedicated)
					  (SERVICE_NAME=RPROODS)
					)
				  )";
		$usuario_db = $this->getVar("{iztDxOpIqg8YnpotWLK-jmzjm8hw6VAUdyFjA2nBchqq3Ls}");
		$pwd_db = $this->getVar("{N93q4_pYvVM_9LM1nqiEPutGLR8l-tMUzrdCk_woFECLv4PaE5Ad}");
		try
		{	
			$_conn = oci_connect($usuario_db, $pwd_db, $db, 'UTF8');
			if ($_conn) 
			{    
				return $_conn;
			}
		}
		catch (PDOException $e) 
		{  
			var_dump(PDOException);
			echo 'Falló la conexión: ' . $e->getMessage();  
		}  
	}
	private function conectarDBOracleCms($ip) { 
		$db ="(DESCRIPTION=
					(ADDRESS=
					  (PROTOCOL=TCP)
					  (HOST=$ip)
					  (PORT=1521)
					)
					(CONNECT_DATA=
					  (SERVER=dedicated)
					  (SERVICE_NAME=RPROODS)
					)
				  )";
		$usuario_db = $this->getVar("{iztDxOpIqg8YnpotWLK-jmzjm8hw6VAUdyFjA2nBchqq3Ls}");
		$pwd_db = $this->getVar("{N93q4_pYvVM_9LM1nqiEPutGLR8l-tMUzrdCk_woFECLv4PaE5Ad}");
		try
		{	
			$_connCMS = oci_connect($usuario_db, $pwd_db, $db);
			if ($_connCMS) 
			{    
				return $_connCMS;
			}
		}
		catch (PDOException $e) 
		{  
			echo 'Falló la conexión: ' . $e->getMessage();  
		}  
	}
	
	private function devolverError($id) 
	{  
		$errores = array
		(  
			array('estado' => "error", "msg" => "petición no encontrada"),  
			array('estado' => "error", "msg" => "petición no aceptada"),  
			array('estado' => "error", "msg" => "petición sin contenido"),
			array('estado' => "error", "msg" => "Coordenadas no coinciden"),
			array('estado' => "error", "msg" => "Documento no fue encontrado"),
			array('estado' => "error", "msg" => "No se puede volver a inyectar un documento que ya se encuentra en Prism"),
			array('estado' => "error", "msg" => "El documento no posee items activos")
		);  
		return $errores[$id];  
	}
	public function procesarLLamada() 
	{  
		if (isset($_REQUEST['url'])) 
		{  
			//si por ejemplo pasamos explode('/','////controller///method////args///') el resultado es un array con elem vacios;
			//Array ( [0] => [1] => [2] => [3] => [4] => controller [5] => [6] => [7] => method [8] => [9] => [10] => [11] => args [12] => [13] => [14] => )
			$url = explode('/', trim($_REQUEST['url'])); 
			//con array_filter() filtramos elementos de un array pasando función callback, que es opcional.
			//si no le pasamos función callback, los elementos false o vacios del array serán borrados 
			//por lo tanto la entre la anterior función (explode) y esta eliminamos los '/' sobrantes de la URL
			$url = array_filter($url);  
			$this->_metodo = strtolower(array_shift($url));  
			$this->_argumentos = $url;  
			$func = $this->_metodo; 
			
			if ((int) method_exists($this, $func) > 0) 
			{  
				if (count($this->_argumentos) > 0) 
				{  
					call_user_func_array(array($this, $this->_metodo), $this->_argumentos);  
				} 
				else 
				{//si no lo llamamos sin argumentos, al metodo del controlador  
					call_user_func(array($this, $this->_metodo));  
				}  
			}  
			else 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(0)), 404);  
			}
		} {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(0)), 404); 
		}		
		 
	}
	private function convertirJson($data) 
	{  
		return json_encode($data);  
	} 
	
	private function tokenBBDD($ip) 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracleCms($ip);
			$stid = oci_parse($conn, "	select valor TOKEN
										from REPORTUSER.TKPY_RS_PARAMETROS
										where TIPO = 'TOKEN'
										and ACTIVO = 'S'
										and FECHA >= sysdate - 16/24 
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function folioBBDD() 
	{  	
		try {

			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select valor FOLIO
										from REPORTUSER.TKPY_RS_PARAMETROS
										where TIPO = 'FOLIO_RS'
										and ACTIVO = 'S' 
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	INSERT INTO REPORTUSER.TKPY_RS_PARAMETROS
											(TIPO,VALOR,FECHA,ACTIVO)
											VALUES ('FOLIO_RS','0',SYSDATE,'S')
										 ");
		
				$r = oci_execute($stid);
				
				return "0";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function obtieneSid() 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select  RPS.GetSid SID
										from DUAL
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$obj_json = json_decode($this->convertirJson($res), true);
				$obj_json2 = $obj_json[0];
				$sid = $obj_json2["SID"];
			   return $sid ; 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosBase() 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	SELECT
									  nvl((select valor from reportuser.TKPY_RS_PARAMETROS where tipo = 'USER_DEFAULT' and activo = 'S'),'SYSADMIN') created_by
									  , d.controller_sid controller_sid
									  ,'RSAMSONITE' origin_application
									  ,1 ROW_VERSION
									  ,0 STATUS
									  ,1 USE_VAT
									  ,d.sbs_no SBS_NO
									  ,d.store_no STORE_NO
									  ,d.subsidiary_sid SUBSIDIARY_SID
									  ,d.store_sid STORE_SID
									  ,SYSDATE CREATED_DATETIME
									FROM rps.document d
									WHERE  rownum = 1
									AND D.STORE_NO = nvl((select valor from reportuser.TKPY_RS_PARAMETROS where tipo = 'STORE_DEFAULT' and activo = 'S'),D.STORE_NO)
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneRowversion($tabla,$sid) 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select  row_version as ROWVERSION
										from $tabla
										where sid = $sid
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$obj_json = json_decode($this->convertirJson($res), true);
				$obj_json2 = $obj_json[0];
				$row_version = $obj_json2["ROWVERSION"];
			   return $row_version ; 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosVendedores($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select e.user_name ID_VENDEDOR
										, Upper(e.full_name) NOMBRE 
										from rps.employee e
										where e.active = 1 
										and e.full_name is not null 
										order by e.full_name asc 
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function obtieneDatosVendedor($user_name) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select e.user_name ID_VENDEDOR
										, Upper(e.full_name) NOMBRE 
										from rps.employee e
										where LOWER(e.user_name) = LOWER('$user_name')
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function obtieneDatosClientes($filtro) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select c.sid id_cliente,s.sbs_no  id_empresa, info1 rut,c.first_name||' '||c.last_name  nombre, c.email correo
										from rps.customer c,rps.subsidiary s
										where c.active = 1
										and (UPPER(c.last_name) like '%$filtro%'
											or UPPER(c.first_name) like '%$filtro%'
											or UPPER(c.info1) like '%$filtro%'
											or UPPER(c.email) like '%$filtro%'
											)
										and s.sid = c.sbs_sid
										and rownum <= 50

										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function obtieneDatosCliente($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select c.sid sid, cust_id bt_id, c.last_name bt_last_name, c.first_name bt_first_name
										from rps.customer c
										where sid = $sid
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	
	private function obtieneDatosCabVentaDTE($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select c.info1 RUT_CLIENTE
											  , TRIM(c.first_name ||' '||c.last_name) NOMBRE_CLIENTE
											  , d.employee1_login_name ID_USUARIO
											  , d.transaction_total_amt MONTO
											  , d.store_no NUMERO_TIENDA
										from rps.document d,rps.customer c
										where d.sid = $sid
										and c.sid(+) = d.bt_cuid
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosDetVentaDTE($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select i.alu SKU
											, description1 NOMBRE
											, description1 DESCRIPCION
											, i.qty CANTIDAD
											, i.price PRECIO_UNITARIO
											, i.qty * i.price PRECIO_TOTAL
										from rps.document d, rps.document_item i
										where d.sid = $sid
										and i.doc_sid = d.sid
										order by i.item_pos asc
									  ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosTiendaDTE($num_tienda) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select s.fiscal_code RUT_EMPRESA
											  ,replace(replace(replace(REPLACE(s.address2,'º',''),'ñ','n'),'Ñ','N'),'''','') DIRECION_DTE
											  ,s.udf2_string  GIRO_DTE
											  ,'2008-03-24'  FECHA_RESOLUCION
											  ,s.udf4_string  RAZON_SOCIAL
											  ,s.udf1_string  COD_SII_SUCURSAL
											  ,replace(replace(replace(REPLACE(s.address5,'º',''),'ñ','n'),'Ñ','N'),'''','') COMUNA
											  ,replace(replace(replace(REPLACE(s.address4,'º',''),'ñ','n'),'Ñ','N'),'''','') ciudad
										from rps.store s
										where s.store_no = $num_tienda
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 



	private function emitirDTE($tipo_dte,$rut_cliente,$nombre_cliente,$id_usuario, $monto,$json_datos_tienda,$json_productos)
	{	

		if($tipo_dte!="" && $monto !="" && $json_datos_tienda !=""){
			//$urldte = "http://localhost:81/WSFactLocal/DteLocal.asmx?WSDL";
			$urldte = "http://10.30.64.139:81/WSFactLocal/DteLocal.asmx?WSDL";
			$this->escribe_log("CierraVenta", $urldte);
			
			$obj_json = json_decode($json_datos_tienda, true);
			$result	 = $obj_json[0];
				
			$rut_empresa = $result["RUT_EMPRESA"];
			$direcion_dte = $result["DIRECION_DTE"];
			$giro_dte = $result["GIRO_DTE"];
			$fecha_resolucion = $result["FECHA_RESOLUCION"];
			$razon_social = $result["RAZON_SOCIAL"];
			$cod_sii_sucursal = $result["COD_SII_SUCURSAL"];
			$comuna = $result["COMUNA"];
			$ciudad =  $result["CIUDAD"];
			$porc_iva = 19;
			$date = date("d/m/Y"); 
			$boleta = "";
			$mensaje_error  = "";
			$mensaje_boleta = "";
			$detalleProd = "";
			$detalleProdDte = "";
			$emaildte="";
				
			$monto_total = round($monto);
			$cont = 1;

			if($monto > 0){

					$result_json = json_decode($json_productos, true);
					foreach ($result_json as $k => $producto) {

						$sku = $producto["SKU"];
						$nombre = $producto["NOMBRE"];
						$descripcion = $producto["DESCRIPCION"];
						$cantidad = $producto["CANTIDAD"];
						$precio_unitario = $producto["PRECIO_UNITARIO"];
						$precio_total = $producto["PRECIO_TOTAL"];
						
						$detalleProdDte = $detalleProdDte."<Detalle>
										<NroLinDet>$cont</NroLinDet>
										<CdgItem>
											<TpoCodigo>ALU</TpoCodigo>
											<VlrCodigo>$sku</VlrCodigo>
										</CdgItem>
										<NmbItem>$nombre</NmbItem>
										<DscItem>$descripcion</DscItem>
										<QtyItem>$cantidad</QtyItem>
										<UnmdItem>Un.</UnmdItem>
										<PrcItem>$precio_unitario</PrcItem>
										<MontoItem>$precio_total</MontoItem>
									</Detalle>";
									
									$cont = $cont  + 1;
					}
					
					
					if($rut_cliente == ""){
						$rut_cliente = "66666666-6";
						$nombre_cliente = "CLIENTE VENTA RAPIDA";
					}	

					$client = new SoapClient(trim($urldte));
					$resultdte = $client->Solicitar_Folio(array('RutEmpresa' => str_replace("-","",$rut_empresa) ,'TipoDocto' => $tipo_dte));
					$status_dte = $resultdte->Solicitar_FolioResult->Estatus;
					
					if($status_dte  == "0"){
						$boleta = $resultdte->Solicitar_FolioResult->Folio;

						$sysdatetime = date("YmdHis", time());
						$timestamp = date("Y-m-d")."T".date("H:i:s");
						$fecha_emision = date("Y-m-d");
						$rut_receptor = $rut_cliente;
						$nombre_receptor = $nombre_cliente;
						$direcion_receptor = "";
						$comuna_receptor = "";
						$ciudad_receptor = "";
						
						$monto_neto = round($monto_total / (1 + ($porc_iva/100) ));
						$monto_exento = 0;
						$monto_iva = round($monto_total - $monto_neto) ;
						$idcabecera = "R".$rut_empresa."T".$tipo_dte."F".$boleta;
						$vendedor = $id_usuario;
						$direcion_dte = $direcion_dte;// substr($direcion_dte,0,70);
						$giro_dte = $giro_dte; //substr($giro_dte,0,80);	
						$mto_email = "";
						if($emaildte != ""){
							$mto_email = "<Referencia>
											<NroLinRef>2</NroLinRef>
											<CodRef>MTO</CodRef>
											<RazonRef>$emaildte</RazonRef>
											<CodVndor ></CodVndor>
											<CodCaja ></CodCaja>
										</Referencia>";
						}
										
						$plantillaDTEBoleta = "<EnvioBOLETA version=\"1.0\"  xmlns=\"http://www.sii.cl/SiiDte\" xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\" xsi:schemaLocation = \"http://www.sii.cl/SiiDte EnvioBOLETA_v11.xsd\">
												<SetDTE ID = \"ENVBOL-$sysdatetime\">
													<Caratula version = \"1.0\">
														<RutEmisor>$rut_empresa</RutEmisor>
														<RutEnvia>$rut_empresa</RutEnvia>
														<RutReceptor>$rut_receptor</RutReceptor>
														<FchResol>$fecha_resolucion</FchResol>
														<NroResol>1</NroResol>
														<TmstFirmaEnv>$timestamp</TmstFirmaEnv>
														<SubTotDTE>
															<TpoDTE>$tipo_dte</TpoDTE>
															<NroDTE>$boleta</NroDTE>
														</SubTotDTE>
													</Caratula>
													<DTE version = \"1.0\">
														<Documento ID = \"$idcabecera\">
															<Encabezado>
																<IdDoc>
																	<TipoDTE>$tipo_dte</TipoDTE>
																	<Folio>$boleta</Folio>
																	<FchEmis>$fecha_emision</FchEmis>
																	<IndServicio>1</IndServicio>
																	<FchVenc>$fecha_emision</FchVenc>
																</IdDoc>
																<Emisor>
																	<RUTEmisor>$rut_empresa</RUTEmisor>
																	<RznSocEmisor>$razon_social</RznSocEmisor>
																	<GiroEmisor>$giro_dte</GiroEmisor>
																	<CdgSIISucur>$cod_sii_sucursal</CdgSIISucur>
																	<DirOrigen>$direcion_dte</DirOrigen>
																	<CmnaOrigen>$comuna</CmnaOrigen>
																	<CiudadOrigen>$ciudad</CiudadOrigen>
																</Emisor>
																<Receptor>
																	<RUTRecep>$rut_receptor</RUTRecep>
																	<RznSocRecep>$nombre_receptor</RznSocRecep>
																	<DirRecep>$direcion_receptor</DirRecep>
																	<CmnaRecep>$comuna_receptor</CmnaRecep>
																	<CiudadRecep>$ciudad_receptor</CiudadRecep>
																</Receptor>
																<Totales>
																	<MntNeto>$monto_neto</MntNeto>
																	<MntExe>$monto_exento</MntExe>
																	<IVA>$monto_iva</IVA>
																	<MntTotal>$monto_total</MntTotal>
																</Totales>
															</Encabezado>
															$detalleProdDte
															<Referencia>
																<NroLinRef>1</NroLinRef>
																<CodRef>CAJA</CodRef>
																<RazonRef ></RazonRef>
																<CodVndor>$vendedor</CodVndor>
																<CodCaja>RS</CodCaja>
															</Referencia>
															$mto_email
														</Documento>
													</DTE>
												</SetDTE>
											</EnvioBOLETA>";
															
							$plantillaDTEBoleta = str_replace(
										array('ñ', 'Ñ','Á','É','Í','Ó','Ú','á','é','í','ó','ú','&'),
										array('n', 'N','A','E','I','O','U','a','e','i','o','u','Y'),
										$plantillaDTEBoleta
									);					
							
							$this->escribe_log("CierraVenta", $plantillaDTEBoleta);
							
							$soap_data = array('ArchivoTXT' => $plantillaDTEBoleta,'TipoArchivo' => 'XML');	
							$resultdte2 = $client->Carga_TXTBoleta($soap_data);
							$status_dte2 = $resultdte2->Carga_TXTBoletaResult->Estatus;
							
							if($status_dte2  != "0"){
									return "ERROR|No se pudo generar la boleta, por favor contactese con el administrador. Codigo error =".$result2->Carga_TXTBoletaResult->Estatus;	
							}else{
								//$env_xml = base64_encode($plantillaDTEBoleta);
								//$resp_pdf = base64_encode($resultdte2->Carga_TXTBoletaResult->PDF);
								$resp_xml = base64_encode($resultdte2->Carga_TXTBoletaResult->XML);
								return "OK|$boleta|$resp_xml";	
							}		
					}else{
						return "ERROR|No se pudo obtener folio para el DTE, por favor contactese con el administrador";	
					}					
			}else{
				return "ERROR|El monto de la boleta debe ser mayor que 0";	
			}		
		
		}else{
			return "ERROR|No se han ingresado parametros";	
		}//fin el if($tipo_dte!="" && $monto !="")
	}//fin de la funcion
	
	private function obtieneTED($xml_b64) 
	{  	
		try {

			$xml = base64_decode($xml_b64);
			$pos_ini = strpos($xml, "<TED version=\"1.0\">");
			$pos_fin = strpos($xml, "</TED>");
			$ted = substr($xml,$pos_ini, $pos_fin - $pos_ini);
			
			return str_replace("<TED version=\"1.0\">","<TED>",$ted."</TED>");
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	/*METODOS PARA INTEGRACION CON RSAMSONITE*/
	private function obtenerFolioBBDD() 
	{  	
		$json_folio = $this->folioBBDD();
		if($json_folio == "0"){
				return "1";
		}else{
			$obj_json = json_decode($json_folio, true);
			$obj_json2 = $obj_json[0];
			$folio = $obj_json2["FOLIO"];
			$folio = $folio + 1;
			return $folio;
		}
	}
	
	/*METODOS PARA INTEGRACION CON RSAMSONITE*/
	private function obtenerToken($ip) 
	{  	
		try {	
			$json_token = $this->tokenBBDD($ip);
			if($json_token == "" || ($json_token && json_decode($json_token, true)[0]["TOKEN"] == null)){
				$conn = $this->conectarDBOracleCms($ip);
				$stid = oci_parse($conn, "	DELETE FROM REPORTUSER.TKPY_RS_PARAMETROS
											where TIPO = 'TOKEN'
										 ");
		
				$r = oci_execute($stid);
				
			
				$url = 'http://'.$ip.'/v1/rest/auth';
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				$pos = strpos($header, "Auth-Nonce:");
				$AuthNonce = trim(str_replace("Auth-Nonce:","",substr($header, $pos,22)));

				$AuthNonceNumerico = intval($AuthNonce,10);
				$AuthNonceResponse =(intval($AuthNonceNumerico/13,10)%99999)*17;

				curl_close($curl);
				


				$url = 'http://'.$ip.'/v1/rest/auth?usr='.$this->getVar("{wTB2j-D7KtU0VS6FurM7Cxrb4gZiuLGXCYzTak50evGo_oHcTsAxmQ_9mwZ9}").'&pwd='.$this->getVar("{lNN3hbmCyalIflpdcfvLQqXQ_AR-PEPw_jYrt4_St6G7vIbJEsYsilDvkVchxO-KVeWS}");
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Nonce: $AuthNonce",
						"Auth-Nonce-Response: $AuthNonceResponse",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				$pos = strpos($header, "Auth-Session:");
				$AuthSession = trim(str_replace("Auth-Session:","",substr($header, $pos,47)));
				curl_close($curl);				

				$conn = $this->conectarDBOracleCms($ip);
				$stid = oci_parse($conn, "	INSERT INTO REPORTUSER.TKPY_RS_PARAMETROS
											(TIPO,VALOR,FECHA,ACTIVO)
											VALUES ('TOKEN','$AuthSession',SYSDATE,'S')
										 ");
		
				$r = oci_execute($stid);
				
				$url = 'http://'.$ip.'/v1/rest/sit?ws=webclient';
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Session: $AuthSession",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
								
				curl_close($curl);				

				
				
				return $AuthSession;
			}else{
				$obj_json = json_decode($json_token, true);
				$obj_json2 = $obj_json[0];
				$token = $obj_json2["TOKEN"];
				return $token;
			}	
		} catch (Exception $e) {
				
		}				
	}
	
	
	private function obtenerTokenLogin($ip,$user,$password) 
	{  	
		try {	

				$url = 'http://'.$ip.'/v1/rest/auth';
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				$pos = strpos($header, "Auth-Nonce:");
				$AuthNonce = trim(str_replace("Auth-Nonce:","",substr($header, $pos,22)));

				$AuthNonceNumerico = intval($AuthNonce,10);
				$AuthNonceResponse =(intval($AuthNonceNumerico/13,10)%99999)*17;

				curl_close($curl);
				


				$url = 'http://'.$ip.'/v1/rest/auth?usr='.$user.'&pwd='.$password;
				$curl = curl_init();
				
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Nonce: $AuthNonce",
						"Auth-Nonce-Response: $AuthNonceResponse",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				
				$pos = strpos($header, "Auth-Session:");
				$AuthSession = trim(str_replace("Auth-Session:","",substr($header, $pos,47)));
				curl_close($curl);				
				
				$url = 'http://'.$ip.'/v1/rest/sit?ws=webclient';
				$curl = curl_init();
								
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Session: $AuthSession",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
								
				curl_close($curl);				
				
				return $AuthSession;
		} catch (Exception $e) {
				
		}				
	}
	
	private function getDatosLogin($usuario) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select e.FULL_NAME NOMBRE,
											  '' APELLIDO,
											  '' CARGO,
											  e.sid||'-'||store_no CODIGO_EXTERNO,
											  '' EMAIL,
											  'Samsonite Mx' EMPRESA,
											  '' FOTO,
											  '' ID_EMPRESA_GRUPO_USUARIO,
											  e.sid ID_USUARIO,
											  'MX' PAIS,
											  S.ADDRESS4 ST_CIUDAD,
											  S.SID ST_CODIGO_EXTERNO,
											  S.ADDRESS2 || S.ADDRESS3 ST_DIRECCION,
											  S.SID ST_ID_TIENDA,
											  '' ST_IMAGEN,
											  S.STORE_CODE ST_NEMOTECNICO,
											  S.STORE_NAME ST_NOMBRE,
											  (SELECT VALOR FROM  REPORTUSER.tkpy_rs_parametros rs2 WHERE rs2.tipo = 'COD_SMART')  ST_PLATAFORMA_PAGO_MED_PAGOS ,
											  '8039a43d91b9c5382240749908b0167a8b9366e5' ST_PLATAFORMA_PAGO_PASS ,
											  '5dfd63bb-ddf6-4b6b-bfd1-8b0a6fd8a499' ST_PLATAFORMA_PAGO_URL,
											  'SAMSONITE' ST_PLATAFORMA_PAGO_USER,
											  '' POLITICA_CAMBIO,
											  '' TICKET_CAMBIO,
											  '' URL_SERVICIO
										from rps.employee e,rps.store s, REPORTUSER.tkpy_rs_parametros rs
										where UPPER(USER_NAME) = UPPER('$usuario')
										and rs.tipo = 'STORE_DEFAULT'
										and s.store_no = rs.valor
										and s.sbs_sid = (select sid from rps.subsidiary where sbs_no = 7)
										and rownum = 1
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$recalcular = "N";
					/*foreach ($res as $col) {
						$precio = intval($col["PRECIO_FINAL_EXTENDIDO_CON_IMP"]);
						$resto = $precio % 10;
						if($resto > 0 ){
							$precio_redondeado = $precio - $resto ;
							if($this->redondeaPrecio($sid,$col["TOKEN"],$ip,$col["ROW_VERSION"],$precio_redondeado) == "OK"){
								$recalcular = "S";
							}			
						}	
					}
					*/

					if($recalcular == "N"){
						return $this->convertirJson($res);
					}else{
						return $this->getVentaDetalle($sid,$ip);
					}		
				}
				else
				{
					return "[]";		
				}		

		} catch (Exception $e) {
			return "[]";
		}				
	}
	
	private function getPing() 
	{  	
		try {
			$this->mostrarRespuesta($this->convertirJson(array('status' => "ok", "msg" => "Ping Realizdo con exito")), 200);
		} catch (Exception $e) {
				
		}				
	}
	
	private function getVentasproceso() 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select d.sid id_venta
											,Trim(NVL(c.first_name,'Cliente Venta Rapida')||' '||NVL(c.last_name,''))  nombre_cliente
											,d.bt_email correo
											,to_char(d.created_datetime,'dd-mm-yyyy HH24:mi') fecha
											,1 id_tipo_venta
											,null es_reserva
											,decode(d.status,0,1,2,1,3,1,4,2,d.status) id_estado_venta
											,c.info1 rut
											,Trim(NVL(c.first_name,'Cliente Venta Rapida')||' '||NVL(c.last_name,'')) nombre
											,c.sid id_cliente
											,d.employee1_sid id_vendedor
											,d.employee1_full_name  nombre_vendedor
											,d.eft_invc_no id_pago
											from rps.document d, RPS.customer c,rps.employee e
											where d.status <> 4
											and d.origin_application = 'RSAMSONITE'
											and c.sid(+) = d.bt_id
											and e.sid(+) = d.employee1_sid
											and rownum <= 50
											order by d.created_datetime desc
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta(strtolower($this->convertirJson($res)), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
				}		

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getVenta($sid,$ip) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select d.sid id_venta
											,d.store_sid id_tienda 
											,c.sid id_cliente
											,Trim(NVL(c.first_name,'Cliente Venta Rapida')||' '||NVL(c.last_name,''))  nombre_cliente
											,decode(d.status,0,1,2,1,3,1,4,2,d.status) id_estado_venta
											,d.transaction_total_amt monto
											,null trx_codigo_externo
											,null trx_codigo_autorizacion
											,null trx_num_operacion
											,d.tender_name trx_medio_pago
											,null trx_num_cuotas
											,null trx_estado
											,null id_tipo_dte
											,d.tracking_no num_folio_dte
											,d.bt_email email_envio
											,null fecha_pago
											,null unidades
											,3348 id_terminal
											,null id_venta_externo
											,null fecha_integracion
											,1 id_tipo_venta
											,null es_reserva
											,c.info1 rut
											,Trim(NVL(c.first_name,'Cliente Venta Rapida')||' '||NVL(c.last_name,''))  nombre
											,d.bt_email correo
											,d.eft_invc_no id_pago
											,d.employee1_sid id_vendedor
											,d.employee1_full_name  nombre_vendedor
											,'#ITEMS#' items
											from rps.document d, RPS.customer c,rps.employee e
											where d.sid = $sid
											and d.origin_application = 'RSAMSONITE'
											and c.sid(+) = d.bt_id
											and e.sid(+) = d.employee1_sid
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$json_cabecera = $this->convertirJson($res);
					$json_items = $this->getVentaDetalle($sid,$ip); 
					$json_cabecera_final = str_replace("#ITEMS#",$json_items,$json_cabecera);
					
					return $json_cabecera_final;
				}
				else
				{
					return "[]";		
				}		

		} catch (Exception $e) {
			return "[]";
		}				
	}
	
	private function getVentaDetalle($sid,$ip) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select di.sid token
											,di.sid id_empresa_producto
											,di.alu sku
											,di.scan_upc ean
											,di.description1 descripcion_corta 
											,di.description1 descripcion_larga
											,null id_empresa_categoria
											,null talla
											,null color
											,null temporada
											,Round(price - tax_amt,2) precio_sin_impuesto
											,Round(price * di.qty,2) precio_con_impuesto
											,Round(disc_amt,2) descuento
											,di.qty cantidad
											,Round(orig_price - orig_tax_amt,2) precio_final_unitario_sin_imp
											,Round((orig_price - orig_tax_amt)*qty,2) precio_final_extendido_sin_imp
											,Round((price-tax_amt)/qty,2) precio_final_unitario_con_imp
											,Round(price,2) precio_final_extendido_con_imp
											,null lote
											,null serie
											,'S' activo
											,null codigo_externo_prod
											,row_version row_version
											from rps.document_item di
											where di.doc_sid = $sid

											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$recalcular = "N";
					/*foreach ($res as $col) {
						$precio = intval($col["PRECIO_FINAL_EXTENDIDO_CON_IMP"]);
						$resto = $precio % 10;
						if($resto > 0 ){
							$precio_redondeado = $precio - $resto ;
							if($this->redondeaPrecio($sid,$col["TOKEN"],$ip,$col["ROW_VERSION"],$precio_redondeado) == "OK"){
								$recalcular = "S";
							}			
						}	
					}
					*/

					if($recalcular == "N"){
						return $this->convertirJson($res);
					}else{
						return $this->getVentaDetalle($sid,$ip);
					}		
				}
				else
				{
					return "[]";		
				}		

		} catch (Exception $e) {
			return "[]";
		}				
	}
	
	private function existeProducto($sku,$sid) 
	{  	

			
		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select i.sid invn_sbs_item_sid 
												   ,d.store_sid fulfill_store_sid
												   ,d.sbs_no fulfill_store_sbs_no
												  ,d.store_no fulfill_store_no
											from rps.invn_sbs_item i,RPS.invn_sbs_item_qty q, rps.document d
											where d.sid = $sid
											and (UPPER(i.alu) = UPPER('$sku') or to_char(i.upc) = '$sku' or to_char(i.upc) = LTRIM('$sku', '0') )
											and q.invn_sbs_item_sid(+) = i.sid
											and (q.qty > 0 or i.non_inventory = 1)
											and q.store_sid(+) = d.store_sid
										 ");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					
					return $this->convertirJson($res);
				}
				else
				{
					return "N";		
				}		

		} catch (Exception $e) {
			return "N";
		}				
	}
	
	private function getLogin() 
	{  	
		try {
			$ip =$_REQUEST['ip'];
			$user =$_REQUEST['user'];
			$pass =$_REQUEST['pass'];
			$token = $this->obtenerTokenLogin($ip,$user,$pass); 
			
			if(strpos($token,"Unauthorized") !== false){				
				$this->mostrarRespuesta($this->convertirJson(array('status' => "error", "error" => "Usuario o passwoord incorrectos")), 200); 
			}else{
				$token = $this->obtenerToken($ip); 
				$datos = $this->getDatosLogin($user) ;
				$obj_json = json_decode($datos, true);
				$obj_json2 = $obj_json[0];
				
				$nombre = $obj_json2["NOMBRE"];
				$apellido = $obj_json2["APELLIDO"];
				$cargo = $obj_json2["CARGO"];
				$codigo_externo = $obj_json2["CODIGO_EXTERNO"];
				$email = $obj_json2["EMAIL"];
				$empresa = $obj_json2["EMPRESA"];
				$foto = $obj_json2["FOTO"];
				$id_empresa_grupo_usuario = $obj_json2["ID_EMPRESA_GRUPO_USUARIO"];
				$id_usuario = $obj_json2["ID_USUARIO"];
				$pais = $obj_json2["PAIS"];
				$st_ciudad = $obj_json2["ST_CIUDAD"];
				$st_codigo_externo = $obj_json2["ST_CODIGO_EXTERNO"];
				$st_direccion = $obj_json2["ST_DIRECCION"];
				$st_id_tienda = $obj_json2["ST_ID_TIENDA"];
				$st_imagen = $obj_json2["ST_IMAGEN"];
				$st_nemotecnico = $obj_json2["ST_NEMOTECNICO"];
				$st_nombre = $obj_json2["ST_NOMBRE"];
				$plataforma_pago_med_pagos = $obj_json2["PLATAFORMA_PAGO_MED_PAGOS"];
				$plataforma_pago_pass = $obj_json2["PLATAFORMA_PAGO_PASS"];
				$plataforma_pago_url = $obj_json2["PLATAFORMA_PAGO_URL"];
				$plataforma_pago_user = $obj_json2["PLATAFORMA_PAGO_USER"];
				$politica_cambio = $obj_json2["POLITICA_CAMBIO"];
				$ticket_cambio = $obj_json2["TICKET_CAMBIO"];
				$url_servicio = $obj_json2["URL_SERVICIO"];

				
				$usuario = [
							[
								"id_usuario" => "$id_usuario",
								"codigo_externo" => "$codigo_externo",
								"nombre" => "$nombre",
								"apellido" => "$apellido",
								"email" => null,
								"foto" => null,
								"cargo" => null,
								"id_empresa_grupo_usuario" => null,
								"empresa" => "$empresa",
								"pais" => "$pais",
								"tiendas" => [
									[
										"id_tienda" => "$st_id_tienda",
										"codigo_externo" => "$st_codigo_externo",
										"nemotecnico" => "$st_nemotecnico",
										"nombre" => "$st_nombre",
										"imagen" => null,
										"direccion" => "$st_direccion",
										"ciudad" => "$st_ciudad",
										"politica_cambio" => "",
										"ticket_cambio" => "",
										"url_servicio" => null,
										"plataforma_pago_url" => "$plataforma_pago_url",
										"plataforma_pago_user" => "$plataforma_pago_user",
										"plataforma_pago_pass" => "$plataforma_pago_pass",
										"plataforma_pago_med_pagos" => "$plataforma_pago_med_pagos"
									]
								],
								"permisos" => [
									["modulo" => "reserva"],
									["modulo" => "inventario_offline"],
									["modulo" => "recepcion_offline"],
									["modulo" => "transferencia"],
									["modulo" => "devolucion"],
									["modulo" => "vendedor"],
									["modulo" => "crear_cliente"]
								],
								"tipos_venta" => [
									["id_tipo_venta" => 1, "nombre" => "Venta Rapida"],
									["id_tipo_venta" => 2, "nombre" => "Venta con despacho a domicilio"],
									["id_tipo_venta" => 3, "nombre" => "Reserva venta"]
								]
							]
						];
				
				$this->mostrarRespuesta($this->convertirJson(array('status' => "ok", "error" => "", "token" => "NOAPLICA", "usuario"=> $usuario )), 200); 
			}		
		} catch (Exception $e) {
				
		}				
	}
	
	
	private function getCrearVenta() 
	{  	

		try {
			$ip =$_REQUEST['ip'];
			$token = $this->obtenerToken($ip); 
			$sid = $this->obtieneSid(); 
			$json_base = $this->obtieneDatosBase(); 
			
			$this->escribe_log("CrearVenta", "************** getCrearVenta  ****************" );
			$this->escribe_log("CrearVenta", $ip);
			$this->escribe_log("CrearVenta", $token);
			$this->escribe_log("CrearVenta", $sid );
			$this->escribe_log("CrearVenta", $json_base );

			$obj_json = json_decode($json_base, true);
			$obj_json2 = $obj_json[0];

			
			$created_by = $obj_json2["CREATED_BY"];
			$origin_application = $obj_json2["ORIGIN_APPLICATION"];
			$sbs_no = $obj_json2["SBS_NO"];
			$store_no = $obj_json2["STORE_NO"];
			$subsidiary_sid = $obj_json2["SUBSIDIARY_SID"];
			$store_sid = $obj_json2["STORE_SID"];

			$mensaje = '[{"sid": "'.$sid.'",
						"created_by": "'.$created_by.'",
						"origin_application": "'.$origin_application.'",
						"subsidiary_uid":"'.$subsidiary_sid.'",
						"store_uid":"'.$store_sid.'",
						"original_store_uid":"'.$store_sid.'",
						"pos_flag1": "00 TICKET",
						"comment2": "RSAMSONITE"
						}]';
			
			
			$url = 'http://'.$ip.'/v1/rest/document';
		
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "POST",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			
			$this->escribe_log("CrearVenta", $response );

			curl_close($curl);
			
			
			/*Actualizar datos de vendedor*/
			$json_base = $this->obtieneDatosVendedor($created_by); 
			$obj_json = json_decode($json_base, true);
			$obj_json2 = $obj_json[0];
			$user_name = $obj_json2["ID_VENDEDOR"];
			$full_name = $obj_json2["NOMBRE"];
			
			$query_update = "	update RPS.document T
										set (employee1_login_name, employee1_full_name,cashier_login_name,cashier_full_name) 
										= (select e.user_name, Upper(e.full_name),e.user_name, Upper(e.full_name)
											from rps.employee e
											where LOWER(e.user_name) = LOWER('$created_by'))
										where T.SID = $sid
									";

			$this->escribe_log("CrearVenta", $query_update );
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, $query_update);
	
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}else {
				$json_base = $this->getVenta($sid,$ip); 
				$json_base = strtolower($json_base);
				$json_base = str_replace('"[]"','[]',$json_base);
				$json_base = str_replace('"[','[',$json_base);
				$json_base = strtolower(str_replace(']"',']',$json_base));
				$this->escribe_log("CrearVenta", $json_base );
				

				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
				}
			}

			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getBorrarVenta() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			
			$conn = $this->conectarDBOracle($ip);
			$stid = oci_parse($conn, "	DELETE FROM RPS.DOCUMENT
										where SID = $sid 
									 ");
	
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" =>"Registro Eliminado" )), 200); 
			}	
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getJsonVenta() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			
			$json_base = $this->getVenta($sid,$ip); 
			$json_base = str_replace('"[]"','[]',$json_base);
			$json_base = str_replace('"[','[',$json_base);
			$json_base = strtolower(str_replace(']"',']',$json_base));

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getVendedores() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			
			$json_base = $this->obtieneDatosVendedores($sid,$ip); 

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "data" => $json_base)), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getClientes() 
	{  	

		try {
			$filtro =$_REQUEST['filtro'];
			$ip =$_REQUEST['ip'];
			
			$json_base = $this->obtieneDatosClientes(strtoupper($filtro),$ip); 

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "data" => $json_base)), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getActualizaVendedor() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$vendedor =$_REQUEST['vendedor'];
			
			try {
				$json_base = $this->obtieneDatosVendedor($vendedor); 
				$obj_json = json_decode($json_base, true);
				$obj_json2 = $obj_json[0];
				$user_name = $obj_json2["ID_VENDEDOR"];
				$full_name = $obj_json2["NOMBRE"];
				
				$query_update = "	update RPS.document T
											set (employee1_login_name, employee1_full_name,cashier_login_name,cashier_full_name) 
											= (select e.user_name, Upper(e.full_name),e.user_name, Upper(e.full_name)
												from rps.employee e
												where LOWER(e.user_name) = LOWER('$vendedor'))
											where T.SID = $sid
										";

				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, $query_update);
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'vendedor'=>"$full_name",  "msg" => "Proceso ejecutado exitosamente")), 200); 
				}
				

			} catch (Exception $e) {
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getActualizaClienteVenta() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$cliente =$_REQUEST['cliente'];
			
			try {
				$json_base = $this->obtieneDatosCliente($cliente); 
				$obj_json = json_decode($json_base, true);
				$obj_json2 = $obj_json[0];
				$user_name = $obj_json2["ID_VENDEDOR"];
				$full_name = $obj_json2["NOMBRE"];
				
				$query_update = "	update RPS.document T
											set (bt_cuid, bt_id,bt_last_name,bt_first_name) 
											= (select c.sid sid, cust_id bt_id, c.last_name bt_last_name, c.first_name bt_first_name
												from rps.customer c
												where sid = '$cliente')
											where T.SID = $sid
										";

				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, $query_update);
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}else {
					$json_base = $this->getVenta($sid,$ip); 
					$json_base = str_replace('"[]"','[]',$json_base);
					$json_base = str_replace('"[','[',$json_base);
					$json_base = strtolower(str_replace(']"',']',$json_base));
					

					if ($err) {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
					} else {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
					}
				}
				

			} catch (Exception $e) {
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function redondeaPrecio($sid,$item,$ip,$rownumber,$precio) 
	{  	

		try {
				$token = $this->obtenerToken($ip); 

				$mensaje = '[{"manual_disc_value": '.$precio.', "manual_disc_type": 0}]';

				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/item/'.$item.'?filter=row_version,eq,'.$rownumber;
				
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "PUT",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);
				var_dump($url);
				var_dump($mensaje);
				var_dump($response);
				if ($err) {
					return "$err";					
				} else {
					return "OK";
				}

		} catch (Exception $e) {
			return "$e";	
		}				
	}
	
	private function getAddProducto() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$sku =$_REQUEST['sku'];
			$ip =$_REQUEST['ip'];
			
			$this->escribe_log("BuscaProducto",$sid);
			$this->escribe_log("BuscaProducto",$sku);
			$this->escribe_log("BuscaProducto",$ip);
			
			$existe_producto = $this->existeProducto($sku,$sid); 

			if ($existe_producto == "N") {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No existe el producto o no tiene stock")), 200); 
			} else {
				$token = $this->obtenerToken($ip); 
				
				$obj_json = json_decode($existe_producto, true);
				$obj_json2 = $obj_json[0];

												  
				$invn_sbs_item_sid = $obj_json2["INVN_SBS_ITEM_SID"];
				$fulfill_store_sid = $obj_json2["FULFILL_STORE_SID"];
				$fulfill_store_sbs_no = $obj_json2["FULFILL_STORE_SBS_NO"];
				$fulfill_store_no = $obj_json2["FULFILL_STORE_NO"];


				$mensaje = '[{"origin_application": "RSAMSONITE",
							"invn_sbs_item_sid": "'.$invn_sbs_item_sid.'",
							"fulfill_store_sid": "'.$fulfill_store_sid.'",
							"document_sid":"'.$sid.'",
							"fulfill_store_sbs_no":"'.$fulfill_store_sbs_no.'",
							"fulfill_store_no":"'.$fulfill_store_no.'",
							"quantity": 1,
							"item_type": 1
							}]';
				
				
				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/item';
				
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);

				$json_base = $this->getVenta($sid,$ip); 
				$json_base = str_replace('"[]"','[]',$json_base);
				$json_base = str_replace('"[','[',$json_base);
				$json_base = strtolower(str_replace(']"',']',$json_base));
				$this->escribe_log("BuscaProducto",$json_base);

				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
				}

				
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getBorrarProducto() 
	{  	

		try {
			$docsid =$_REQUEST['docsid'];
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			
			$token = $this->obtenerToken($ip); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$docsid.'/item/'.$sid;
				
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "DELETE",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getModificarCantidadProducto() 
	{  	

		try {
			$docsid =$_REQUEST['docsid'];
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			$cantidad =$_REQUEST['cantidad'];
			
			$mensaje = '[{
							"quantity": '.$cantidad.'
							}]';
							
			
			$token = $this->obtenerToken($ip); 
			$row_version = $this->obtieneRowversion("RPS.DOCUMENT_ITEM",$sid); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$docsid.'/item/'.$sid.'?filter=row_version,eq,'.$row_version;
				
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "PUT",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "cantidad modificada exitosamente")), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	
	private function getCierraVenta() 
	{  	
		/*el mensaje debe devolver
		estado --> el ok o error
		imprimir --> flag que imprime boleta debe ser "si"
		data --> base64 con el xml del dte
		*/	
		try {
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			$mensaje =$_REQUEST['mensaje'];
			
			$this->escribe_log("CierraVenta", "************** getCierraVenta  ****************" );
			$this->escribe_log("CierraVenta", $sid);
			$this->escribe_log("CierraVenta", $ip);
			$this->escribe_log("CierraVenta", $mensaje);
			$imprimir = "si";
			$xml_dte = "";

			$json_data_pago = base64_decode($mensaje);
			$obj_data_pago  = json_decode($json_data_pago, true);
			
			$datos_cab_venta = $this->obtieneDatosCabVentaDTE($sid);
			$datos_det_venta = $this->obtieneDatosDetVentaDTE($sid);
			
			$obj_cab_venta = json_decode($datos_cab_venta, true);
			

			$obj_json2 = $obj_cab_venta[0];
			$rut_cliente =  $obj_json2["RUT_CLIENTE"];
			$nombre_cliente =  $obj_json2["NOMBRE_CLIENTE"];
			$id_usuario =  $obj_json2["ID_USUARIO"];
			$monto = $obj_json2["MONTO"];
			$num_tienda = $obj_json2["NUMERO_TIENDA"];
			
			$datos_tienda = $this->obtieneDatosTiendaDTE($num_tienda) ;

			$resp_dte = $this->emitirDTE("39",$rut_cliente,$nombre_cliente,$id_usuario, $monto,$datos_tienda,$datos_det_venta);
			
			$this->escribe_log("CierraVenta", $resp_dte);
			
			$explode_resp = explode("|", $resp_dte);

			if ($explode_resp[0] != "OK") {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $explode_resp[1])), 200); 
			} else {
				$folio = $explode_resp[1];
				$xml_b64 = $explode_resp[2];

				$rdc_datos_adquirencia = $obj_data_pago["datos_adquirencia"];
				
				$medio_pago = "";
				$rdc_medio_pago = $obj_data_pago["medio_pago"];
				if($rdc_medio_pago == "CREDITO"){
					$medio_pago = "RDCCRE";
				}else{
					$medio_pago = "RDCDEB";
				}		

				$mensaje = '[{"origin_application":"RSAMSONITE"
							 ,"taken":'.$monto.'
							 ,"document_sid":"'.$sid.'"
							 ,"creditAuth":"'.$rdc_datos_adquirencia["COD_AUTO"].'"
							 ,"authorization_code":"'.$rdc_datos_adquirencia["COD_AUTO"].'"
							 ,"eftdata0":"'.base64_encode($json_data_pago).'"
							 ,"tender_type":2
							 ,"tender_name":"'.$medio_pago.'"
							 ,"creditType":"'.$medio_pago.'"
							 ,"card_number":"'.str_replace("*","",$rdc_datos_adquirencia["NUM_TARJETA"]).'"
							 ,"card_type_name":"'.$medio_pago.'"}]';
							
				$this->escribe_log("CierraVenta",$mensaje);
				$token = $this->obtenerToken($ip); 
				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/tender/?sort=created_datetime,asc';
				$this->escribe_log("CierraVenta",$url);	
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);			
				$this->escribe_log("CierraVenta",$response);	
				
				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$ted = $this->obtieneTED($xml_b64);
					
					$mensaje2 = '[{"tracking_number":"'.$folio.'"
								  ,"fiscal_document_number":"'.$folio.'"
								  ,"udf_clob1":"'.str_replace('"','\"',$ted).'"
								  ,"comment2":"RSAMSONITE"}]';
								
					$this->escribe_log("CierraVenta",$mensaje2);
					$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
					$url2 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
					$this->escribe_log("CierraVenta",$url2);	
					$curl2 = curl_init();

					curl_setopt_array($curl2, [
					CURLOPT_URL => $url2,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_CUSTOMREQUEST => "PUT",
					CURLOPT_POSTFIELDS => $mensaje2,
					CURLOPT_HTTPHEADER => [
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
					],
					]);

					$response2 = curl_exec($curl2);
					$err2 = curl_error($curl2);
					curl_close($curl2);			
					$this->escribe_log("CierraVenta",$response2);
					if ($err2) {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err2)), 200); 
					} else {
						$mensaje3 = '[{"status":4}]';
									
						$this->escribe_log("CierraVenta",$mensaje3);
						$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
						$url3 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
						$this->escribe_log("CierraVenta",$url3);	
						$curl3 = curl_init();

						curl_setopt_array($curl3, [
						CURLOPT_URL => $url3,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_ENCODING => "",
						CURLOPT_MAXREDIRS => 10,
						CURLOPT_TIMEOUT => 30,
						CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
						CURLOPT_SSL_VERIFYPEER => false,
						CURLOPT_CUSTOMREQUEST => "PUT",
						CURLOPT_POSTFIELDS => $mensaje3,
						CURLOPT_HTTPHEADER => [
						"Auth-Session: $token",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
						],
						]);

						$response3 = curl_exec($curl3);
						$err3 = curl_error($curl3);
						curl_close($curl3);			
						$this->escribe_log("CierraVenta",$response3);
						if ($err3) {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err3)), 200); 
						}else{
							
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'imprimir'=> "si",'folio'=> "$folio", "data" => "$xml_b64")), 200);
						}
					}
				}

			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getCierraVentaUrovo() 
	{  	
		/*el mensaje debe devolver
		estado --> el ok o error
		data --> base64 con el xml del dte
		*/	
		try {
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			$mensaje =$_REQUEST['mensaje'];
			$folio = $this->obtenerFolioBBDD();
			
			$this->escribe_log("CierraVenta", "************** getCierraVenta  ****************" );
			$this->escribe_log("CierraVenta", $sid);
			$this->escribe_log("CierraVenta", $ip);
			$this->escribe_log("CierraVenta", $mensaje);
			$this->escribe_log("CierraVenta", $folio);
			$imprimir = "no"; /*la impresion se realiza desde el midleware*/
			$xml_dte = "";

			$json_data_pago = base64_decode($mensaje);
			$obj_data_pago  = json_decode($json_data_pago, true);
			
			
			$rdc_datos_adquirencia = $obj_data_pago["datos_adquirencia"];
			$medio_pago = "";
			$rdc_medio_pago = $obj_data_pago["medio_pago"];
			$monto = $obj_data_pago["total"];
			
			$json_smart = base64_decode($rdc_datos_adquirencia["LOG_SMART"]);
			$this->escribe_log("CierraVenta","*****************************************************************");	
			$this->escribe_log("CierraVenta",$rdc_datos_adquirencia["LOG_SMART"]);
			$this->escribe_log("CierraVenta",$json_smart);
			$this->escribe_log("CierraVenta","*****************************************************************");				
			$obj_smart  = json_decode($json_smart, true);
			
			$tender_type = "2";
			if($obj_smart["CARD_TYPE"]!= "1"){
				$medio_pago = "RPSDEB";
				$tender_type = "11";
			}else{
				$medio_pago = "RPSCRE";
				$tender_type = "2";
			}
			
			
			$mensaje = '[{"origin_application":"RSAMSONITE"
						 ,"taken":'.$monto.'
						 ,"document_sid":"'.$sid.'"
						 ,"creditAuth":"'.$rdc_datos_adquirencia["COD_AUTO"].'"
						 ,"authorization_code":"'.$rdc_datos_adquirencia["COD_AUTO"].'"
						 ,"eftdata0":"'.$rdc_datos_adquirencia["LOG_SMART"].'"
						 ,"eftdata1":"'.$obj_smart["CARD_NAME"].'"
						 ,"eftdata2":"'.$obj_smart["BRAND_NAME"].'"
						 ,"tender_type":"'.$tender_type.'"
						 ,"tender_name":"'.$obj_smart["BRAND_NAME"].'"
						 ,"creditType":"'.$medio_pago.'"
						 ,"card_number":"'.substr($rdc_datos_adquirencia["NUM_TARJETA"],-4).'"
						 ,"card_type_name":"'.$medio_pago.'"}]';
						
			$this->escribe_log("CierraVenta",$mensaje);
			$token = $this->obtenerToken($ip); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/tender/?sort=created_datetime,asc';
			$this->escribe_log("CierraVenta",$url);	
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "POST",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			
			$this->escribe_log("CierraVenta",$response);	
			
			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
					$mensaje3 = '[{"status":4,"document_number": '.$folio.'}]';
									
					$this->escribe_log("CierraVenta",$mensaje3);
					$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
					$url3 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
					$this->escribe_log("CierraVenta",$url3);	
					$curl3 = curl_init();

						curl_setopt_array($curl3, [
						CURLOPT_URL => $url3,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_ENCODING => "",
						CURLOPT_MAXREDIRS => 10,
						CURLOPT_TIMEOUT => 30,
						CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
						CURLOPT_SSL_VERIFYPEER => false,
						CURLOPT_CUSTOMREQUEST => "PUT",
						CURLOPT_POSTFIELDS => $mensaje3,
						CURLOPT_HTTPHEADER => [
						"Auth-Session: $token",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
						],
						]);

					$response3 = curl_exec($curl3);
					$err3 = curl_error($curl3);
					curl_close($curl3);			
					$this->escribe_log("CierraVenta",$response3);
					if ($err3) {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err3)), 200); 
					}else{
						
						$conn = $this->conectarDBOracle();
						$stid = oci_parse($conn, "	UPDATE REPORTUSER.TKPY_RS_PARAMETROS
													SET VALOR = VALOR + 1
													WHERE TIPO = 'FOLIO_RS'
													AND ACTIVO = 'S'
												 ");
				
						$r = oci_execute($stid);
						if (!$r) {
							$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->escribe_log("CierraVenta", $e['message']);
						}else{
							$mensaje3 = '[{"status":4,"document_number": '.$folio.'}]';
									
							$this->escribe_log("CierraVenta",$mensaje3);
							$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
							$url3 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
							$this->escribe_log("CierraVenta",$url3);	
							$curl3 = curl_init();

							curl_setopt_array($curl3, [
							CURLOPT_URL => $url3,
							CURLOPT_RETURNTRANSFER => true,
							CURLOPT_ENCODING => "",
							CURLOPT_MAXREDIRS => 10,
							CURLOPT_TIMEOUT => 30,
							CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
							CURLOPT_SSL_VERIFYPEER => false,
							CURLOPT_CUSTOMREQUEST => "PUT",
							CURLOPT_POSTFIELDS => $mensaje3,
							CURLOPT_HTTPHEADER => [
							"Auth-Session: $token",
							"Content-Type: application/json; charset=UTF-8",
							"Accept: application/json,version=2"
							],
							]);

							$response3 = curl_exec($curl3);
							$err3 = curl_error($curl3);
							curl_close($curl3);			
							$this->escribe_log("CierraVenta",$response3);
							if ($err3) {
								$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err3)), 200); 
							}else{
								$conn = $this->conectarDBOracle();
								$stid = oci_parse($conn, "	UPDATE RPS.PRISM_SEQUENCE
															SET previous_value = previous_value - 1
															WHERE STORE_SID IS NULL
															AND WORKSTATION_SID IS NULL
															AND SEQ_LEVEL = 0
															AND DOC_SEQ_TYPE = 0
															AND TENANT_SID IS NOT NULL
														 ");
						
								$r = oci_execute($stid);
								if (!$r) {
									$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
									$this->escribe_log("CierraVenta", $e['message']);
								}
								
								$conn = $this->conectarDBOracle();
								$stid = oci_parse($conn, "	UPDATE RPS.DOCUMENT
															SET CASHIER_LOGIN_NAME = EMPLOYEE1_LOGIN_NAME
															,CASHIER_FULL_NAME = EMPLOYEE1_FULL_NAME
															,employee1_sid = (select sid from RPS.employee where user_name = EMPLOYEE1_LOGIN_NAME)
															,cashier_sid = (select sid from RPS.employee where user_name = EMPLOYEE1_LOGIN_NAME)
															WHERE origin_application =  'RSAMSONITE'
															AND SID = $sid
														 ");
						
								$r = oci_execute($stid);
								if (!$r) {
									$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
									$this->escribe_log("CierraVenta", $e['message']);
								}
						
						
								$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'imprimir'=> "no",'folio'=> "$folio", "data" => "")), 200);
							}	
							
							
							
						}
					}	
			}	


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getModificarCantidadASN() 
	{  	

		try {
			$vousid =$_REQUEST['vousid'];
			$recvitem =$_REQUEST['recvitem'];
			$itemnote1 =$_REQUEST['itemnote1'];
			$qty =$_REQUEST['qty'];
			
			$query_update = "";
				if($qty >= 0 ){
					$query_update = "	update rps.vou_item
										set item_note1 = '$itemnote1'
										, qty = $qty
										, row_version = row_version + 1 
										where vou_sid= $vousid 
										and sid= $recvitem
											";
				}else{
					$query_update = "	update rps.vou_item
										set item_note1 = '$itemnote1'
										, row_version = row_version + 1 
										where vou_sid= $vousid 
										and sid= $recvitem
											";
				}	

				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, $query_update);
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 500); 	
				}else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'vendedor'=>"$full_name",  "msg" => "Proceso ejecutado exitosamente")), 200); 
				}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 500);
		}				
	}
	
	private function getDocumentoHqUrl() {

		try {
            if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{

               
                    $url = $_GET['data'];
					$ip = $_GET['hostname'];
					$token = $this->obtenerToken($ip); 

					// Initialize cURL session
					$curl = curl_init();

					curl_setopt_array($curl, [
						CURLOPT_URL => $url,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_CUSTOMREQUEST => "GET",
						CURLOPT_POSTFIELDS => $json,
						CURLOPT_HTTPHEADER => [
						"Auth-Session: $token",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
						]
						]);
						
						$jsonResp = "";
						try{
							$jsonResp = curl_exec($curl);
							
						}catch(Exception $e2){
							$jsonResp = $e2->getMessage();						
						}
						
						$err = curl_error($curl);
						

						curl_close($curl);
					if ($err) {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
					} else {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $jsonResp)), 200); 
					}
           		 }
       		 } catch (Exception $e) {
           	 $this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
        	}  		
	}

	private function actualizaReporteX() {
		// Connect to Oracle database
		$conn = $this->conectarDBOracle();
	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else if (!isset($_REQUEST['sid'])) {
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			} else{
				$param1 = $_REQUEST['sid'];	
		
				if (!$param1) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "Missing required parameter: sid")), 500); 
				}
		
				// Define the procedure call
				$sql = 'CALL RPS.TKPY_REPORT_XZ(:param1, :param2)';
				$stid = oci_parse($conn, $sql);
		
				// Bind input and output parameters
				oci_bind_by_name($stid, ':param1', $param1);
				
				// Use OCI_CLOB for large output
				$clob = oci_new_descriptor($conn, OCI_D_LOB);
				oci_bind_by_name($stid, ':param2', $clob, -1, OCI_B_CLOB);
		
				// Execute the procedure
				if (!oci_execute($stid, OCI_NO_AUTO_COMMIT)) {
					$error = oci_error($stid);
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $error['message'])), 500); 
				}
		
				// Retrieve the CLOB data
				$output = $clob->load();
				if (!$output) {
					$output = "No data returned from procedure.";
				}
		
				// Return response as JSON
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",  "msg" => $output)), 200); 

				// Commit transaction
				oci_commit($conn);
			}
		} catch (Exception $e) {
			// Handle errors
			echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
		} finally {
			// Free resources and close connection
			if (isset($clob)) {
				$clob->free();
			}
			if (isset($stid)) {
				oci_free_statement($stid);
			}
			oci_close($conn);
		}
	}

	private function actualizarReporteXML() 
{  
    try {
        // Leer el cuerpo JSON de la solicitud
        $input = json_decode(file_get_contents('php://input'), true);
		
		$reporte = $_GET['reportXmlChunks'];
		
        $sid = $input['sid'] ?? null;
        $reportXmlChunks = $input['reportXmlChunks'] ?? [];

        if (!$sid || empty($reportXmlChunks)) {
            $this->mostrarRespuesta($this->convertirJson(['estado' => "error", 'msg' => 'Parámetros faltantes o vacíos']), 400);
            return;
        }

        // Conectar a la base de datos
        $conn = $this->conectarDBOracle();


		// Limpiar el campo report_xml antes de comenzar la actualización
		$query_clear = "UPDATE rps.zout_control SET report_xml = NULL WHERE sid = :sid";
		$stid_clear = oci_parse($conn, $query_clear);
		oci_bind_by_name($stid_clear, ':sid', $sid);

		$r_clear = oci_execute($stid_clear, OCI_NO_AUTO_COMMIT);
		if (!$r_clear) {
			$e = oci_error($stid_clear);
			oci_rollback($conn); // Deshacer cambios en caso de error
			$this->mostrarRespuesta($this->convertirJson(['estado' => "error", 'msg' => $e['message']]), 500);
			return;
		}
		
        foreach ($reportXmlChunks as $chunk) {
            // Actualizar la base de datos concatenando cada fragmento
            $query_update = "
                    UPDATE rps.zout_control 
                    SET report_xml = NVL(report_xml, '') || :chunk 
                    WHERE sid = :sid ";
            $stid_update = oci_parse($conn, $query_update);
            oci_bind_by_name($stid_update, ':chunk', $chunk, -1);
            oci_bind_by_name($stid_update, ':sid', $sid);

            $r = oci_execute($stid_update, OCI_NO_AUTO_COMMIT);
            if (!$r) {
                $e = oci_error($stid_update);
                oci_rollback($conn); // Deshacer cambios en caso de error
                $this->mostrarRespuesta($this->convertirJson(['estado' => "error", 'msg' => $e['message']]), 500);
                return;
            }
        }

        // Confirmar los cambios después de procesar todos los fragmentos
        oci_commit($conn);

        $this->mostrarRespuesta($this->convertirJson(['estado' => "ok", 'msg' => "XML actualizado exitosamente"]), 200);
    } catch (Exception $e) {
        $this->mostrarRespuesta($this->convertirJson(['estado' => "error", 'msg' => $e->getMessage()]), 500);
    }
}

	

	/*
	 * getVoucherItems - Portado desde MX (UY v1.1)
	 * Devuelve todas las lineas del voucher (RPS.VOU_ITEM) + ALU.
	 * Campos usados por el WebClient: SID (linea), ITEM_SID (producto), QTY, ORIG_QTY, ALU.
	 * Cambio respecto a MX: el SID se envia como bind variable (evita SQL injection).
	 */
	private function getVoucherItems(){
		try {
			$sid = isset($_REQUEST['sid']) ? trim($_REQUEST['sid']) : '';
			$this->escribe_log("ConsultaVoucher", "Sid : ".$sid);

			if ($sid === '' || !ctype_digit($sid)) {
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 400);
				return;
			}

			$conn = $this->conectarDBOracle();

			$sql = "SELECT vi.*, isi.ALU FROM RPS.VOU_ITEM vi
				INNER JOIN RPS.INVN_SBS_ITEM isi ON vi.ITEM_SID = isi.SID
				WHERE vi.VOU_SID = :sid";
			$stid = oci_parse($conn, $sql);
			oci_bind_by_name($stid, ":sid", $sid);

			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("ConsultaVoucher", "Error: ".$e['message']);
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 500);
				return;
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			$this->escribe_log("ConsultaVoucher", "Sid : ".$sid." filas: ".$nrows);

			if ($nrows > 0) {
				$this->mostrarRespuesta($this->convertirJson($res), 200);
			} else {
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 404);
			}
		} catch (Exception $e) {
			$this->escribe_log("ConsultaVoucher", "Excepcion: ".$e->getMessage());
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e->getMessage())), 500);
		}
	}


}  

$api = new Api();
$api->procesarLLamada();  

?>