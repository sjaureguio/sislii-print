# Print API V3

API de impresión para el sistema de restaurantes.

El navegador abre una ventana del agente HTTP con el ticket como JSON comprimido con DEFLATE y codificado en Base64 en el parámetro `data`.

- `GET /print/stock-balance` imprime el cuadre en la impresora asociada a su caja.
- `GET /print/final-balance` imprime el arqueo de caja.
- `GET /print/orders` imprime las comandas. Si el pedido incluye una precuenta automática, el agente la imprime en CAJA después de confirmar todas las comandas. El ajuste por local para Para llevar y Delivery viene desactivado.
