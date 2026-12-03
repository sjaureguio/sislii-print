# Print API V3
## Api para impresión de comandas para el sistema de restaurantes.

### Impresión de cuadres de stock

Configura `STOCK_BALANCE_PRINT_KEY` en Laravel y en el entorno PHP del agente de impresión. Ambos deben usar la misma clave hexadecimal de 64 caracteres. Puedes generar una con `openssl rand -hex 32`. PHP necesita la extensión OpenSSL habilitada.

`POST /print/stock-balance` recibe como texto el contenido cifrado generado por Laravel. El agente envía el ticket a la impresora asociada a la caja del cuadre.

### Cerrar e imprimir caja

`POST /print/final-balance` recibe el ticket cifrado generado por Laravel y lo imprime en la impresora CAJA del local. Usa la misma clave `STOCK_BALANCE_PRINT_KEY` que la impresión de cuadres de stock.

### Precuenta después de la comanda

`POST /print/orders` usa la misma clave `STOCK_BALANCE_PRINT_KEY`. El agente imprime la precuenta en CAJA cuando confirma todas las comandas del pedido. En Laravel, el ajuste de local para Para llevar y Delivery viene desactivado por defecto.
