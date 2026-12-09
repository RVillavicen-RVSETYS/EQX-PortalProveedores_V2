<?php

namespace App\Models\Facturas;

use PDO; // Asegúrate de importar PDO si es necesario
use BD_Connect; // Asegúrate de que la conexión esté disponible
use BD_ConnectHES;

// Incluye conección a la BD
if (!defined('INCLUDE_CHECK')) {
    define('INCLUDE_CHECK', true);
    require_once '../config/BD_Connect.php';
}

require_once __DIR__ . '/../../../config/BD_ConnectHES.php';

class HistorialFacturas_Mdl
{
    private $db, $dbHes;
    private static $debug = 0; // Cambiar a 0 para desactivar mensajes de depuración

    public function __construct()
    {
        if (self::$debug) {
            echo "<h2>Ya estamos dentro de la Clase HistorialFacturas.</h2>";
        }
        $this->db = new BD_Connect(); // Instancia de la conexión a la base de datos
        $this->dbHes = new BD_ConnectHES();
    }

    public function obtenerHistorial($filtroFecha, $filtroProveedor)
    {
        if (self::$debug) {
            echo "Ya entro a la función para obtener el Historial De Facturas.<br>";
        }
        try {

            $sql = "SELECT
                        cp.id AS 'Acuse',
                        cp.fechaReg AS 'FechaReg',
                        cp.estatus AS 'EstatusContable',
                        cp.claseDocto AS 'ClaseDocto',
                        cp.idProveedor AS 'IdProveedor',
                        pvd.pais AS 'Pais',
                        cp.referencia AS 'Referencia',
                        cp.basePago AS 'BasePago',
                        cp.fechaVence AS 'FechaVence',
                        dtcp.OC AS 'OC',
                        dtcp.numsRecep AS 'NumRecep',
                        dtcp.monedaDtCp AS 'TipoMonedaDtcp',
                        fac.uuid AS 'UUID',
                        fac.urlPDF AS 'FacPDF',
                        fac.urlXML AS 'FacXML',
                        fac.rfcReceptor AS 'RfcReceptor',
                        fac.validada AS 'Validada',
                        pvd.nombre AS 'NombreProveedor',
                        fac.id AS 'IdFactura',
                        CONCAT( IFNULL( fac.serie, '' ), IFNULL( fac.folio, '' ) ) AS 'FolioFactura',
                        fac.idCatMetodoPago AS 'MetodoPago',
                        fac.monto AS 'MontoFactura',
                        fac.idCatTipoMoneda AS 'MonedaFactura',
                        dtpg.idFactura AS 'FactComp',
                        dtpg.montoComp AS 'MontoComp',
                        dtpg.monedaComp AS 'MonedaComp',
                        dtpg.cantComp AS 'CantComp',
                        dtpg.insolutos AS 'Insolutos',
                        cp.comentRegresa AS 'ComentRegresa',
                        ntac.id AS 'IdentNotaCred',
                        ntac.uuid AS 'UuidNotaCred',
                        ntac.urlPDF AS 'NotaCredPDF',
                        ntac.urlXML AS 'NotaCredXML',
                        ntac.subtotal AS 'SubTotalNC',
                        ntac.total AS 'TotalNC',
                        ntac.idCatTipoMoneda AS 'IdCatTipoMonedaNC',
                        CONCAT( ntac.serie, ' ', ntac.folio ) AS 'FolioNC',
                        uuidRelacionado,
                        ntac.fechaReg AS 'FechaRegNC',
                        ntac.idCatTipoMoneda AS 'TipoMonedaNotaCred',
                        DATE_FORMAT( cp.fechaReg, '%Y-%m-%d' ) AS 'FechaRegistro',
                    IF
                        ( cta.corto > 0, DATE_FORMAT( DATE_ADD( cp.fechaReg, INTERVAL cta.corto DAY ), '%Y-%m-%d' ), '' ) AS 'FechaPosibleVencimiento' 
                    FROM
                        compras cp
                        INNER JOIN proveedores pvd ON cp.idProveedor = pvd.id
                        INNER JOIN (
                        SELECT
                            dtcmp.idCompra,
                            dtcmp.ordenCompra AS OC,
                            GROUP_CONCAT( DISTINCT dtcmp.noRecepcion ORDER BY dtcmp.noRecepcion ASC SEPARATOR ', ' ) AS numsRecep,
                            SUM( dtcmp.monto ) AS montoTotal,
                            dtcmp.idCatTipoMoneda AS monedaDtCp 
                        FROM
                            detcompras dtcmp 
                        GROUP BY
                            dtcmp.idCompra 
                        ) dtcp ON cp.id = dtcp.idCompra
                        INNER JOIN cfdi_facturas fac ON cp.id = fac.idCompra
                        LEFT JOIN (
                        SELECT
                            dtComPag.uuidFact AS idFactura,
                            COUNT( dtComPag.id ) AS cantComp,
                            SUM( dtComPag.importePagado ) AS montoComp,
                            dtComPag.idCatTipoMoneda AS monedaComp,
                            MIN( dtComPag.saldoInsoluto ) AS insolutos 
                        FROM
                            cfdi_complementoPagoDet dtComPag 
                        GROUP BY
                            dtComPag.uuidFact 
                        ORDER BY
                            dtComPag.saldoInsoluto ASC 
                        ) dtpg ON fac.uuid = dtpg.idFactura 
                        AND cp.estatus = 2
                        LEFT JOIN cfdi_notasCreditos ntac ON cp.id = ntac.idCompra
                        LEFT JOIN conf_tiempoAtencion cta ON cp.idCatTiempoAtencion = cta.id 
                    WHERE
                        cp.id > 0
                        $filtroFecha 
                        $filtroProveedor";

            // Modo debug para imprimir consulta con parámetros
            if (self::$debug) {
                $params = [];
                $this->db->imprimirConsulta($sql, $params, 'Obtener El Historial De Facturas:');
            }

            $stmt = $this->db->prepare($sql);
            //$stmt->bindParam('', $nivel, \PDO::PARAM_INT);
            $stmt->execute();

            $dataResul = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (self::$debug) {
                echo '<br>Resultado de Query:';
                var_dump($dataResul);
                echo '<br><br>';
            }

            if ($dataResul) {
                return ['success' => true, 'data' => $dataResul];
            } else {
                if (self::$debug) {
                    echo "Error Al Obtener El Historial.<br>";
                }
                return ['success' => false, 'message' => 'Error Al Obtener El Historial.'];
            }
        } catch (\PDOException $e) {
            // Captura de errores y almacenamiento en el log
            $timestamp = date("Y-m-d H:i:s");
            error_log("[$timestamp] app/Models/HistorialFacturas_Mdl.php -> Error Al Listar Facturas Recibidas: " . $e->getMessage(), 3, LOG_FILE_BD);
            return ['success' => false, 'message' => 'Error Al Listar Facturas Recibidas. Notifica a tu administrador'];
        }
    }

    public function buscaPagoSilme($fechaInicial, $fechaFinal)
    {
        self::$debug = 0;
        if (self::$debug) {
            echo "Ya entro a la función para actualizar los Pagos.<br>";
        }
        try {

            $sql = "SELECT
                        cpd.id AS IdPagoDet,
                        cpd.idAcuse AS IdAcuse,
                        com.folio AS OC,
                        (
                        SELECT
                            GROUP_CONCAT( DISTINCT rec.folio ORDER BY rec.folio SEPARATOR ', ' ) 
                        FROM
                            compras_PagosRecepcion cpr
                            INNER JOIN recepciones rec ON cpr.idRecepcion = rec.id 
                        WHERE
                            cpr.idComprasPagosDet = cpd.id 
                        ) AS HES,
                        cpa.montoPagado AS MontoPagado,
                        cpa.residual AS SaldoInsoluto,
                        cp.idSatMoneda AS Moneda,
                        cp.tipoCambio AS TipoCambio,
                        ( cpa.montoPagado * cp.tipoCambio ) AS MontoTipoCambio,
                        cp.monedaTipoCambio AS MonedaTipoCambio,
                        cp.idSatFormaPago AS FormaPago,
                        sfp.clave AS FormaPagoSAT,
                        cp.fechaPago AS FechaPago,
                        cb.idClaveBanco AS IdBanco,
                        cb.noCuenta AS NoCuenta
                    FROM
                        compras_Pagos cp
                        INNER JOIN compras_PagosAplicados cpa ON cp.id = cpa.idComprasPagos
                        INNER JOIN compras_PagosDet cpd ON cpa.idComprasPagosDet = cpd.id
                        INNER JOIN compras com ON cpd.idCompra = com.id
                        INNER JOIN sat_formapago sfp ON cp.idSatFormaPago = sfp.id
                        LEFT JOIN cuentasbancarias cb ON cp.idCuentaBancaria = cb.id
                    WHERE
                        cp.fechaPago BETWEEN :fechaInicial AND :fechaFinal
                        AND cpa.idCatTipoMovimiento <> 'AF'
                        AND cpd.idAcuse IS NOT NULL
                        AND EXISTS ( SELECT 1 FROM compras_PagosRecepcion cpr WHERE cpr.idComprasPagosDet = cpd.id ) 
                        AND cpd.estatus = 1
                        AND cpa.estatus = 1";

            // Modo debug para imprimir consulta con parámetros
            if (self::$debug) {
                $params = [
                    ':fechaInicial' => $fechaInicial,
                    ':fechaFinal' => $fechaFinal
                ];
                $this->dbHes->imprimirConsulta($sql, $params, 'Actualizar Los Pagos:');
            }

            $stmt = $this->dbHes->prepare($sql);
            $stmt->bindParam(':fechaInicial', $fechaInicial, PDO::PARAM_STR);
            $stmt->bindParam(':fechaFinal', $fechaFinal, PDO::PARAM_STR);
            $stmt->execute();

            $dataResul = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $cantResult = count($dataResul);

            if (self::$debug) {
                echo '<br>Resultado de Query:';
                var_dump($dataResul);
                echo '<br><br>';
            }

            if ($cantResult > 0) {
                return ['success' => true, 'cantResul' => $cantResult, 'data' => $dataResul];
            } else {

                if ($cantResult == 0) {
                    return ['success' => false, 'message' => 'No se encontraron pagos nuevos en este rango de fechas.'];
                } else {
                    if (self::$debug) {
                        echo "Error Al Buscar Pagos.<br>";
                    }
                    return ['success' => false, 'message' => 'Error Al Buscar Pagos.'];
                }
            }
        } catch (\PDOException $e) {
            // Captura de errores y almacenamiento en el log
            $timestamp = date("Y-m-d H:i:s");
            error_log("[$timestamp] app/Models/HistorialFacturas_Mdl.php -> Error Al Buscar Pagos En Silme: " . $e->getMessage() . PHP_EOL, 3, LOG_FILE_BD);
            return ['success' => false, 'message' => 'Error Al Buscar Pagos En Silme. Notifica a tu administrador'];
        }
    }

    public function insertarPagos($dataPagos)
    {
        self::$debug = 0;
        if (self::$debug) {
            echo "Ya entro a la función para actualizar los Pagos.<br>";
        }
        try {

            $sql = "INSERT IGNORE INTO pagos_compras ( idPagoDet, idAcuse, OC, HES, montoPagado, saldoInsoluto, moneda, tipoCambio, montoTipoCambio, monedaTipoCambio, formaPago, formaPagoSAT, noCuenta, idClaveBanco, fechaPago, fechaReg)
                    VALUES ( :idPagoDet, :idAcuse, :OC, :HES, :montoPagado, :saldoInsoluto, :moneda, :tipoCambio, :montoTipoCambio, :monedaTipoCambio, :formaPago, :formaPagoSAT, :noCuenta, :idClaveBanco, :fechaPago, NOW());";

            // Modo debug para imprimir consulta con parámetros
            if (self::$debug) {

                foreach ($dataPagos as $pago) {
                    $tipoCambio = $pago['TipoCambio'] ?? null;
                    $montoTipoCambio = $pago['MontoTipoCambio'] ?? $pago['MontoPagado'];
                    $monedaTipoCambio = $pago['MonedaTipoCambio'] ?? $pago['Moneda'];
                    $params = [
                        ':idPagoDet' => $pago['IdPagoDet'],
                        ':idAcuse' => $pago['IdAcuse'],
                        ':OC' => $pago['OC'],
                        ':HES' => $pago['HES'],
                        ':montoPagado' => $pago['MontoPagado'],
                        ':saldoInsoluto' => $pago['SaldoInsoluto'],
                        ':moneda' => $pago['Moneda'],
                        ':tipoCambio' => ($tipoCambio === null || $tipoCambio === '') ? 1 : $tipoCambio,
                        ':montoTipoCambio' => $montoTipoCambio,
                        ':monedaTipoCambio' => $monedaTipoCambio,
                        ':formaPago' => $pago['FormaPago'],
                        ':formaPagoSAT' => $pago['FormaPagoSAT'],
                        ':noCuenta' => $pago['NoCuenta'],
                        ':idClaveBanco' => $pago['IdBanco'],
                        ':fechaPago' => $pago['FechaPago']
                    ];
                    $this->db->imprimirConsulta($sql, $params, 'Actualizar Los Pagos:');
                }
            }

            $stmt = $this->db->prepare($sql);
            $cant = 0;
            foreach ($dataPagos as $pago) {
                $stmt->bindValue(':idPagoDet', $pago['IdPagoDet'], PDO::PARAM_INT);
                $stmt->bindValue(':idAcuse', $pago['IdAcuse'], PDO::PARAM_INT);
                $stmt->bindValue(':OC', $pago['OC'], PDO::PARAM_STR);
                $stmt->bindValue(':HES', $pago['HES'], PDO::PARAM_STR);
                $tipoCambio = $pago['TipoCambio'] ?? null;
                $montoTipoCambio = $pago['MontoTipoCambio'] ?? $pago['MontoPagado'];
                $monedaTipoCambio = $pago['MonedaTipoCambio'] ?? $pago['Moneda'];
                $stmt->bindValue(':montoPagado', $pago['MontoPagado'], PDO::PARAM_STR);
                $stmt->bindValue(':saldoInsoluto', $pago['SaldoInsoluto'], PDO::PARAM_STR);
                $stmt->bindValue(':moneda', $pago['Moneda'], PDO::PARAM_STR);
                $stmt->bindValue(':tipoCambio', ($tipoCambio === null || $tipoCambio === '') ? 1 : $tipoCambio, PDO::PARAM_STR);
                $stmt->bindValue(':montoTipoCambio', $montoTipoCambio, PDO::PARAM_STR);
                $stmt->bindValue(':monedaTipoCambio', $monedaTipoCambio, PDO::PARAM_STR);
                $stmt->bindValue(':formaPago', $pago['FormaPago'], PDO::PARAM_INT);
                $stmt->bindValue(':formaPagoSAT', $pago['FormaPagoSAT'], PDO::PARAM_STR);
                $stmt->bindValue(':noCuenta', $pago['NoCuenta'], PDO::PARAM_NULL);
                $stmt->bindValue(':idClaveBanco', $pago['IdBanco'], PDO::PARAM_NULL);
                $stmt->bindValue(':fechaPago', $pago['FechaPago'], PDO::PARAM_STR);

                $cant += $stmt->rowCount();
            }

            $filasAfectadas = $cant;

            if (self::$debug) {
                echo '<br>Resultado de Query:';
                var_dump($filasAfectadas);
                echo '<br><br>';
            }

            if ($filasAfectadas) {
                return ['success' => true, 'data' => 'Pagos Actualizados Correctamente'];
            } else {
                if (self::$debug) {
                    echo "No Se Encontraron Nuevos Pagos.<br>";
                }
                return ['success' => false, 'message' => 'No Se Encontraron Nuevos Pagos.'];
            }
        } catch (\PDOException $e) {
            // Captura de errores y almacenamiento en el log
            $timestamp = date("Y-m-d H:i:s");
            error_log("[$timestamp] app/Models/HistorialFacturas_Mdl.php -> Error Al Registrar Pagos: " . $e->getMessage() . PHP_EOL, 3, LOG_FILE_BD);
            return ['success' => false, 'message' => 'Error Al Registrar Pagos. Notifica a tu administrador'];
        }
    }
}
