import requests
from bs4 import BeautifulSoup
import json
import re

# URL do site
url = "https://fazenda.prefeitura.rio/cosip/"

# Faz a requisição HTTP
try:
    response = requests.get(url)
    response.raise_for_status()  # Verifica se a requisição foi bem-sucedida
except requests.RequestException as e:
    print(f"Erro ao acessar o site: {e}")
    exit(1)

# Parseia o HTML com BeautifulSoup
soup = BeautifulSoup(response.text, 'html.parser')

# Encontra a tabela mais recente (assumindo que é a primeira tabela da página)
table = soup.find('table')
if not table:
    print("Erro: Nenhuma tabela encontrada na página.")
    exit(1)

# Lista para armazenar os dados no formato desejado
rates = []

# Extrai as linhas da tabela
rows = table.find_all('tr')[1:]  # Ignora o cabeçalho
for row in rows:
    cols = row.find_all('td')
    if len(cols) >= 2:
        range_text = cols[0].text.strip()
        value_text = cols[1].text.strip()

        # Limpa o valor monetário: remove 'R$', pontos (separadores de milhares) e substitui vírgula por ponto
        value_text = value_text.replace('R$', '').replace('.', '').replace(',', '.').strip()
        if value_text.lower() == 'isento':
            value_text = '0'

        # Inicializa kwh_min e kwh_max com valores padrão para evitar NameError
        kwh_min = None
        kwh_max = None

        # Extrai kwh_min e kwh_max do texto da faixa
        try:
            if "Até" in range_text:
                kwh_min = 0
                match = re.search(r'Até (\d+)', range_text)
                if match:
                    kwh_max = int(match.group(1))
                else:
                    continue  # Pula se não encontrar o padrão
            elif "Superior a" in range_text:
                match = re.search(r'Superior a (\d+) até (\d+)', range_text)
                if match:
                    kwh_min = int(match.group(1)) + 1
                    kwh_max = int(match.group(2))
                else:
                    # Para a última faixa (ex.: "Superior a 200000")
                    match = re.search(r'Superior a (\d+)', range_text)
                    if match:
                        kwh_min = int(match.group(1)) + 1
                        kwh_max = 9223372036854775807  # Valor máximo especificado
                    else:
                        continue  # Pula se não encontrar o padrão
            else:
                continue  # Pula linhas que não correspondem ao formato esperado

            # Adiciona ao resultado apenas se kwh_min e kwh_max foram definidos
            if kwh_min is not None and kwh_max is not None:
                rates.append({
                    "kwh_min": kwh_min,
                    "kwh_max": kwh_max,
                    "preco": float(value_text)
                })

        except (ValueError, AttributeError) as e:
            print(f"Erro ao processar a faixa '{range_text}': {e}")
            continue

# Verifica se algum dado foi extraído
if not rates:
    print("Erro: Nenhum dado válido foi extraído da tabela.")
    exit(1)

# Salva os dados em um arquivo JSON sem formatação (minificado)
import logging
from datetime import datetime

# Configurar o logger
logger = logging.getLogger('RioDeJaneiroLogger')
logger.setLevel(logging.INFO)

# Criar um FileHandler no modo append ('a')
handler = logging.FileHandler('/tmp/iluminacao-publica.log', mode='a')
handler.setLevel(logging.INFO)

# Definir o formato das mensagens
formatter = logging.Formatter('%(asctime)s - %(levelname)s - %(message)s', datefmt='%d/%m/%Y %H:%M')
handler.setFormatter(formatter)

# Adicionar o handler ao logger (remover handlers existentes para evitar duplicatas)
logger.handlers = []
logger.addHandler(handler)

# Salva os dados em um arquivo JSON sem formatação (minificado)
try:
    with open('/var/www/html/cidades/riodejaneiro.json', 'w', encoding='utf-8') as json_file:
        json.dump(rates, json_file, ensure_ascii=False, separators=(',', ':'))
    current_time = datetime.now().strftime("%d/%m/%Y %H:%M")
    logger.info(f"Dados extraídos e salvos em '/var/www/html/cidades/riodejaneiro.json' em {current_time}")
except Exception as e:
    current_time = datetime.now().strftime("%d/%m/%Y %H:%M")
    logger.error(f"Erro ao salvar o arquivo JSON: {e} em {current_time}")
    exit(1)