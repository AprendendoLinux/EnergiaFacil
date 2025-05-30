#!/bin/sh

# Inicia o serviço crond em segundo plano com nível de log 2
/usr/sbin/crond -b -l 1 2

# Aguarda um breve momento para garantir que o crond inicie
sleep 1

# Inicia o httpd em foreground para manter o container ativo
/usr/sbin/httpd -DFOREGROUND
