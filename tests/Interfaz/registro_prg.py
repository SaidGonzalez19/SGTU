"""Regresión HTTP. Ejecutar contra una instancia desechable y vacía de SGTU."""

import http.cookiejar
import sys
import urllib.error
import urllib.parse
import urllib.request


class SinRedireccion(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


url = sys.argv[1]
cliente = urllib.request.build_opener(
    urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), SinRedireccion()
)


def consultar(destino):
    with cliente.open(destino, timeout=5) as respuesta:
        assert respuesta.status == 200
        return respuesta.read().decode()


assert 'Todavía no hay turnos registrados.' in consultar(urllib.parse.urljoin(url, '?vista=historial'))
try:
    with cliente.open(url, data=b'accion=registrar', timeout=5) as respuesta:
        raise AssertionError(f'El POST debía devolver 303, no {respuesta.status}.')
except urllib.error.HTTPError as redireccion:
    assert redireccion.code == 303, redireccion.code
    destino = urllib.parse.urljoin(url, redireccion.headers['Location'])

resultado = consultar(destino)
assert 'Turno T01 registrado.' in resultado
assert resultado.count('data-cancelar-turno=') == 1
recarga = consultar(destino)
assert recarga.count('data-cancelar-turno=') == 1
assert 'data-cancelar-turno="T01"' in recarga
assert 'id="resultado-operacion"' not in recarga
historial = consultar(urllib.parse.urljoin(url, '?vista=historial'))
assert historial.count('<th scope="row">') == 1
print('POST 303 → GET; la recarga conserva T01 como único turno y no repite el aviso del servidor.')
