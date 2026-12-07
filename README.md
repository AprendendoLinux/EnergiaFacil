# Documentação do Sistema Controle de Energia

## Visão Geral
O **Controle de Energia** é uma aplicação web desenvolvida para auxiliar usuários na gestão eficiente do consumo de energia elétrica. O sistema permite monitorar o consumo mensal em tempo real, calcular custos com base em taxas específicas, rastrear leituras de fechamento e gerar relatórios detalhados. Ele é projetado para uso residencial e comercial, oferecendo funcionalidades como acompanhamento de picos de consumo, alertas para economia de energia, histórico de uso e conformidade com regulamentações locais, especialmente no que diz respeito às taxas de iluminação pública. A interface é amigável, responsiva e acessível em dispositivos móveis e desktops.

O objetivo principal do sistema é capacitar os usuários a gerenciar melhor seus gastos energéticos, identificar oportunidades de economia e planejar finanças com base em dados precisos. Ele é particularmente útil para consumidores que desejam entender melhor suas contas de luz e otimizar o uso de energia.

## Arquitetura do Sistema
O Controle de Energia é construído com uma arquitetura modular, utilizando tecnologias modernas para o backend, frontend e banco de dados. A seguir, estão os principais componentes da arquitetura:

### Tecnologias Utilizadas
- **PHP 7.x/8.x**: Linguagem principal para lógica do servidor, gerenciamento de sessões e interações com o banco de dados.
- **MySQL**: Banco de dados relacional para armazenamento de informações de usuários, leituras, taxas de iluminação pública e aferições.
- **Tailwind CSS**: Framework CSS para estilização responsiva e moderna da interface do usuário.
- **JavaScript**: Usado para interatividade no lado do cliente, como validação de formulários, modais e navegação dinâmica.
- **PHPMailer**: Biblioteca para envio de e-mails, utilizada em funcionalidades como recuperação de senha.
- **PDO (PHP Data Objects)**: Interface para acesso seguro ao banco de dados MySQL, com suporte a consultas preparadas para prevenir injeção SQL.

### Estrutura Geral
- **Backend**: Os arquivos PHP lidam com autenticação, validação de dados, cálculos de consumo e interações com o banco de dados.
- **Frontend**: Interfaces são construídas com HTML e Tailwind CSS, com JavaScript para dinamismo.
- **Banco de Dados**: Um banco MySQL armazena dados em tabelas relacionadas, com chaves estrangeiras e constraints para integridade.
- **Configuração**: Arquivos de configuração (`config.db.php`, `config.smtp.php`) gerenciam conexões ao banco e configurações de e-mail.

## Funcionalidades Principais
O sistema oferece um conjunto robusto de funcionalidades para atender às necessidades de gestão energética:

1. **Autenticação de Usuários**:
   - Login seguro com e-mail e senha, utilizando hash BCRYPT para proteção.
   - Gerenciamento de sessões com cookies de 30 dias, configurados com `HttpOnly` e `SameSite=Lax`.
   - Recuperação de senha via e-mail, com suporte a SMTP através do PHPMailer.
   - Registro de novos usuários com validação rigorosa de senha (mínimo de 8 caracteres, com letras maiúsculas, minúsculas, números e caracteres especiais).

2. **Configuração Inicial**:
   - Configuração de taxas de iluminação pública para 33 faixas de consumo (ex.: 0-80 kWh, 81-100 kWh, até acima de 200000 kWh).
   - Definição do tipo de medidor (4, 5 ou 6 posições) para cálculos precisos de consumo.
   - Registro da leitura inicial, incluindo datas de início e fim do ciclo, kWh inicial e preço por kWh, extraídos da conta de luz.
   - Interface de boas-vindas com vídeo explicativo para orientar novos usuários.

3. **Monitoramento de Consumo**:
   - Registro de aferições (leituras de kWh) com cálculo automático de consumo diário e total.
   - Suporte a "viradas" do medidor (quando o contador zera após atingir o valor máximo).
   - Cálculo de custos com base no consumo, preço do kWh e taxas de iluminação pública aplicáveis.
   - Exibição de métricas como média diária de consumo, kWh consumido na última aferição e valor total da conta.

4. **Relatórios e Alertas**:
   - Relatórios detalhados com histórico de consumo, custos e faixas de taxas aplicadas.
   - Alertas para picos de consumo, ajudando os usuários a identificar padrões de uso elevado.
   - Histórico de ciclos de fechamento armazenado para consulta futura.

5. **Gerenciamento de Ciclos de fechamento**:
   - Criação e edição de ciclos de leitura (períodos de fechamento).
   - Movimentação de leituras antigas para um histórico, mantendo a leitura ativa atualizada.
   - Validação de unicidade de datas e kWh para evitar duplicações.

6. **Funcionalidades Administrativas**:
   - Gerenciamento de usuários (criação, edição, exclusão) restrito a administradores.
   - Atualização de nomes, senhas e tipos de medidor de outros usuários.
   - Visualização de todos os usuários registrados.

7. **Interface Responsiva**:
   - Design adaptável para dispositivos móveis e desktops, utilizando Tailwind CSS.
   - Modais interativos para mensagens de erro, vídeos explicativos e confirmações.
   - Formulários com validação no cliente e no servidor para garantir dados corretos.

## Descrição dos Arquivos
A seguir, uma descrição detalhada de cada arquivo fornecido e sua função no sistema:

1. **config.db.php**:
   - **Propósito**: Configura a conexão com o banco de dados MySQL usando PDO.
   - **Funcionalidades**:
     - Define credenciais do banco via variáveis de ambiente (padrão: host `mysql-server`, banco `dev`, usuário `contadeluz`, senha `contadeluz@123`).
     - Configura opções PDO para tratamento de erros, modo de busca e prevenção de injeção SQL.
     - Registra logs de conexão quando `$ENABLE_DEBUG_LOGS` está ativado.
   - **Uso**: Incluído em todos os arquivos que interagem com o banco de dados.

2. **config.smtp.php**:
   - **Propósito**: Configura o PHPMailer para envio de e-mails.
   - **Funcionalidades**:
     - Define configurações SMTP (host `postfix`, porta `25`, sem autenticação por padrão).
     - Permite depuração detalhada (nível 2) para troubleshoot de problemas de e-mail.
     - Suporta configurações SSL/TLS relaxadas para testes (desativa verificação de certificados).
     - Define remetente padrão (`energia-facil@echelon.aprendendolinux.com`, nome `Energia Fácil`).
   - **Uso**: Usado para recuperação de senha e notificações por e-mail.

3. **index.php**:
   - **Propósito**: Página de login do sistema.
   - **Funcionalidades**:
     - Valida credenciais de login (e-mail e senha) contra o banco de dados.
     - Redireciona usuários autenticados para `sistema.php` (se configurado) ou `setup.php` (se configuração inicial pendente).
     - Exibe formulário de login estilizado com Tailwind CSS e modal de erro.
     - Inclui link para recuperação de senha (`esqueceu_sua_senha.php`).
   - **Uso**: Ponto de entrada para usuários não autenticados.

4. **setup.php** e **setup-frontend.php**:
   - **Propósito**: Gerencia a configuração inicial do sistema para novos usuários.
   - **Funcionalidades**:
     - **setup.php**:
       - Verifica autenticação e redireciona usuários configurados para `sistema.php`.
       - Processa formulário de configuração (taxas, leitura inicial, tipo de medidor).
       - Valida dados (datas, kWh, preços) e armazena em `taxa_iluminacao_publica` e `leituras_ativas`.
       - Usa transações PDO para garantir consistência.
     - **setup-frontend.php**:
       - Exibe página de boas-vindas com descrição do sistema e vídeo explicativo.
       - Apresenta formulário para configuração inicial com 33 faixas de taxas, datas de leitura, kWh inicial e preço.
       - Inclui validação no cliente (HTML5) e estilização com Tailwind CSS.
   - **Uso**: Acessado automaticamente após o primeiro login.

5. **sistema.php**:
   - **Propósito**: Dashboard principal para monitoramento de consumo.
   - **Funcionalidades**:
     - Exibe métricas como kWh total, média diária, última aferição, custo total e taxa de iluminação aplicada.
     - Calcula consumo considerando viradas do medidor (`calcularKwh`).
     - Suporta funcionalidades administrativas (gerenciamento de usuários).
     - Redireciona usuários não configurados para `setup.php`.
     - Inclui o frontend via `frontend.php` (não fornecido).
   - **Uso**: Acessado após login e configuração inicial.

6. **classe.php**:
   - **Propósito**: Atualiza ás taxas de iluminação pública para usuários existentes.
   - **Funcionalidades**:
     - Valida e processa 33 faixas de taxas enviadas via POST.
     - Armazena taxas em formato JSON na tabela `taxa_iluminacao_publica`.
     - Usa transações PDO para consistência.
     - Registra erros em logs quando `$ENABLE_DEBUG_LOGS` está ativado.
   - **Uso**: Acessado para reconfiguração de taxas.

7. **afericao.php**:
   - **Propósito**: Gerencia aferições (leituras de kWh).
   - **Funcionalidades**:
     - Adiciona novas aferições com data, kWh atual e leitura associada.
     - Calcula consumo diário e total, considerando viradas do medidor.
     - Aplica taxas de iluminação pública com base no consumo total.
     - Suporta exclusão de aferições.
     - Retorna respostas em JSON para integração com frontend.
   - **Uso**: Usado para registrar leituras periódicas.

8. **ciclo.php**:
   - **Propósito**: Gerencia ciclos de fechamento (leituras ativas e históricas).
   - **Funcionalidades**:
     - Cria novas leituras ativas ou edita existentes.
     - Move leituras antigas para `historico_leituras` antes de criar novas.
     - Valida unicidade de datas e kWh em leituras ativas e históricas.
     - Usa transações PDO para consistência.
   - **Uso**: Acessado para iniciar ou atualizar ciclos de fechamento.

9. **usuarios.php**:
   - **Propósito**: Gerencia operações de usuários (cadastro, edição, exclusão, alteração de senha).
   - **Funcionalidades**:
     - Cadastro de novos usuários com validação de e-mail, nome e senha.
     - Edição de nome, senha e tipo de medidor.
     - Exclusão de usuários (exceto o próprio usuário logado).
     - Alteração de senha com verificação da senha atual.
     - Retorna respostas em JSON.
   - **Uso**: Usado por administradores para gerenciar contas.

## Esquema do Banco de Dados
O sistema utiliza as seguintes tabelas no banco de dados MySQL:

1. **usuarios**:
   - **Colunas**:
     - `id` (PK, auto-incremento): Identificador do usuário.
     - `mail` (varchar): E-mail único.
     - `password` (varchar): Senha hasheada (BCRYPT).
     - `name` (varchar): Nome completo.
     - `admin` (boolean): Indica se é administrador (0 ou 1).
     - `tipo_medidor` (varchar): Tipo de medidor (4, 5 ou 6 posições).
   - **Propósito**: Armazena informações de autenticação e configuração do usuário.

2. **leituras_ativas**:
   - **Colunas**:
     - `id` (PK, auto-incremento): Identificador da leitura.
     - `user_id` (FK, ref. usuarios.id): ID do usuário.
     - `leitura_atual` (date): Data de início do ciclo.
     - `proxima_leitura` (date): Data de fim do ciclo.
     - `kwh_leitura` (int): kWh inicial do ciclo.
     - `preco_kwh` (float): Preço por kWh.
   - **Propósito**: Armazena o ciclo de fechamento ativo.

3. **historico_leituras**:
   - **Colunas**: Mesmas de `leituras_ativas`.
   - **Propósito**: Armazena ciclos de fechamento concluídos.

4. **taxa_iluminacao_publica**:
   - **Colunas**:
     - `id` (PK, auto-incremento): Identificador da configuração.
     - `user_id` (FK, ref. usuarios.id): ID do usuário.
     - `configuracao` (JSON): Array de `{kwh_min, kwh_max, preco}` para 33 faixas.
   - **Propósito**: Armazena taxas de iluminação pública por faixa de consumo.

5. **afericoes**:
   - **Colunas**:
     - `id` (PK, auto-incremento): Identificador da aferição.
     - `user_id` (FK, ref. usuarios.id): ID do usuário.
     - `leitura_id` (FK, ref. leituras_ativas.id): ID da leitura associada.
     - `data_afericao` (date): Data da leitura.
     - `kwh_atual` (int): kWh lido.
     - `kwh_dia` (int): Consumo diário calculado.
     - `total_reais` (float): Custo total (kWh × preço + taxa).
     - `faixa_consumo` (varchar): Faixa de consumo aplicada.
     - `virada` (boolean): Indica se houve virada do medidor.
   - **Propósito**: Registra leituras periódicas de consumo.

**Constraints**:
- Chaves estrangeiras (`user_id`, `leitura_id`) garantem relacionamentos.
- `ON DELETE CASCADE` remove registros relacionados ao excluir um usuário.
- Índices em `mail` (usuarios) e `user_id` (outras tabelas) otimizam consultas.

## Instruções de Uso
### 1. **Acesso ao Sistema**
- **URL**: Acesse `index.php` no navegador.
- **Login**: Insira e-mail e senha. Novos usuários devem ser registrados por um administrador via `usuarios.php`.
- **Recuperação de Senha**: Clique em "Esqueci minha senha" para receber instruções por e-mail.

### 2. **Configuração Inicial**
- Após o primeiro login, o sistema redireciona para `setup.php` se a configuração estiver incompleta.
- **Passos**:
  1. Escolha o tipo de medidor (4, 5 ou 6 posições).
  2. Insira as taxas de iluminação pública para as 33 faixas de consumo (consulte a conta de luz ou regulamentação local).
  3. Configure a leitura inicial:
     - **Início da Leitura**: Data da última leitura (conta de luz).
     - **Fim da Leitura**: Data da próxima leitura (geralmente 30 dias após).
     - **kWh Inicial**: Valor do contador no início do ciclo.
     - **Preço do kWh**: Valor por kWh (ex.: R$ 0,75).
  4. Revise os dados e clique em "Salvar Configuração".
- **Dica**: Assista ao vídeo explicativo na página de boas-vindas para orientação.

### 3. **Monitoramento de Consumo**
- Acesse `sistema.php` para visualizar o dashboard.
- **Métricas Disponíveis**:
  - kWh total consumido no ciclo.
  - Média diária de consumo.
  - Última aferição (data e kWh).
  - Custo total (incluindo taxas de iluminação pública).
- **Registrar Aferições**:
  - Acesse a seção de aferições (via formulário em `sistema.php` ou endpoint `afericao.php`).
  - Insira a data e o kWh atual do medidor.
  - O sistema calcula o consumo diário e aplica taxas automaticamente.

### 4. **Gerenciamento de Ciclos**
- Use `ciclo.php` para criar ou editar ciclos de fechamento:
  - **Novo Ciclo**: Insira novas datas, kWh inicial e preço do kWh. O ciclo anterior é movido para o histórico.
  - **Edição**: Atualize datas ou valores de um ciclo existente.
- Certifique-se de que as datas não se sobreponham a ciclos existentes.

### 5. **Tarefas Administrativas**
- **Gerenciar Usuários** (apenas administradores):
  - Acesse `usuarios.php` via interface administrativa.
  - Crie novos usuários, edite nomes/senhas/tipos de medidor ou exclua contas.
- **Alterar Senha**:
  - Use a funcionalidade de alteração de senha em `usuarios.php`, fornecendo a senha atual e a nova.

### 6. **Solução de Problemas**
- **Erros de Login**: Verifique e-mail/senha ou use a recuperação de senha.
- **Erros de Configuração**: Certifique-se de preencher todas as taxas e datas corretamente.
- **Logs**: Consulte os logs do servidor (quando `$ENABLE_DEBUG_LOGS` está ativado) para detalhes de erros.

## Considerações de Segurança
O sistema implementa várias medidas de segurança para proteger dados e usuários:

1. **Autenticação**:
   - Senhas são hasheadas com BCRYPT, um algoritmo robusto.
   - Requisitos de senha rigorosos (8+ caracteres, letras maiúsculas/minúsculas, números, caracteres especiais).
   - Sessões usam cookies `HttpOnly` e `SameSite=Lax` para prevenir ataques CSRF.

2. **Proteção de Dados**:
   - Consultas ao banco usam PDO com prepared statements para evitar injeção SQL.
   - Dados de entrada são validados no cliente (HTML5) e no servidor.
   - Dados sensíveis (e-mails, nomes) são sanitizados com `htmlspecialchars`.

3. **E-mail Seguro**:
   - PHPMailer suporta SSL/TLS, embora configurado com verificação relaxada para testes.
   - Endereço de remetente fixo reduz riscos de spoofing.

4. **Controle de Acesso**:
   - Apenas administradores podem gerenciar outros usuários.
   - Usuários não podem excluir suas próprias contas.
   - Redirecionamentos garantem que usuários não configurados acessem apenas `setup.php`.

5. **Logs de Depuração**:
   - Logs detalhados ajudam a identificar problemas sem expor dados sensíveis ao usuário.

## Requisitos de Implantação
Para implantar o sistema, configure o ambiente conforme abaixo:

### Requisitos do Servidor
- **Sistema Operacional**: Linux/Windows com servidor web (Apache/Nginx).
- **PHP**: Versão 7.x ou 8.x com extensões PDO e MySQL.
- **Servidor Web**: Apache com suporte a `.htaccess` ou Nginx com configuração equivalente.
- **Banco de Dados**: MySQL 5.7+ ou MariaDB.

### Dependências
- **PHPMailer**: Incluído em `/PHPMailer/src/`. Certifique-se de que os arquivos `PHPMailer.php`, `Exception.php` e `SMTP.php` estão presentes.
- **Tailwind CSS**: Carregado via CDN (`https://cdn.tailwindcss.com`).
- **Fontes Google**: Inter (400, 600, 700) para estilização.

### Configuração
1. **Banco de Dados**:
   - Crie o banco `dev` (ou outro nome) e importe o schema das tabelas descritas.
   - Configure as credenciais em `config.db.php` ou via variáveis de ambiente (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).

2. **Servidor SMTP**:
   - Atualize `config.smtp.php` com as configurações do provedor SMTP (host, porta, usuário, senha).
   - Habilite autenticação (`smtp_auth = 1`) e configure criptografia (`ssl` ou `tls`) para produção.

3. **Arquivos**:
   - Copie todos os arquivos PHP para o diretório do servidor web (ex.: `/var/www/html`).
   - Certifique-se de que `/PHPMailer/src/` está acessível.
   - Configure permissões de escrita para logs se `$ENABLE_DEBUG_LOGS` estiver ativado.

4. **Variáveis de Ambiente** (opcional):
   - Defina `DB_*` para credenciais do banco.
   - Use um arquivo `.env` com biblioteca como `vlucas/phpdotenv` para gerenciar variáveis.

### Passos de Implantação
1. Configure o servidor web para apontar para o diretório do projeto.
2. Importe o schema do banco de dados.
3. Ajuste `config.db.php` e `config.smtp.php` conforme necessário.
4. Teste o acesso a `index.php` no navegador.
5. Verifique os logs do servidor para erros de conexão ou permissões.

## Sugestões de Melhorias
Para aprimorar o sistema, considere as seguintes melhorias:

1. **Gráficos e Visualizações**:
   - Adicione gráficos de consumo (ex.: Chart.js) para visualizar tendências.
   - Crie dashboards com comparações mensais ou anuais.

2. **Suporte Multi-Medidor**:
   - Permita que um usuário gerencie múltiplos medidores (ex.: residencial e comercial).

3. **Notificações Avançadas**:
   - Envie alertas por e-mail ou SMS para picos de consumo ou vencimento de contas.
   - Melhore os templates de e-mail com HTML personalizado.

4. **Internacionalização**:
   - Adicione suporte a múltiplos idiomas (ex.: inglês, espanhol).
   - Localize formatos de data e moeda.

5. **API para Integração**:
   - Desenvolva endpoints RESTful para integração com aplicativos móveis.
   - Exponha métricas de consumo e funcionalidades de aferição.

6. **Automação**:
   - Integre com medidores inteligentes para leituras automáticas.
   - Adicione lembretes automáticos para novas aferições.

7. **Segurança Avançada**:
   - Implemente autenticação de dois fatores (2FA).
   - Adicione políticas de bloqueio após tentativas de login fracassadas.

8. **Testes**:
   - Desenvolva testes unitários (PHPUnit) para lógica de cálculo e validação.
   - Realize testes de carga para garantir escalabilidade.

## Créditos
Desenvolvido por **Henrique Fagundes** ([https://henrique.tec.br](https://henrique.tec.br)). Todos os direitos reservados.

## Contato e Suporte
Para dúvidas, sugestões ou suporte, entre em contato com o desenvolvedor via [https://henrique.tec.br](https://henrique.tec.br). Consulte os logs do servidor para detalhes de erros e habilite `$ENABLE_DEBUG_LOGS` para depuração detalhada.

---

> Teste do ClaudeBoard: linha adicionada para testar pull requests.
