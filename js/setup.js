document.addEventListener('DOMContentLoaded', () => {
    const welcomePage = document.getElementById('welcomePage');
    const setupFormPage = document.getElementById('setupFormPage');
    const showSetupFormButton = document.getElementById('showSetupForm');
    const showWelcomePageButton = document.getElementById('showWelcomePage');
    const setupForm = document.getElementById('setupForm');
    const setupData = document.getElementById('setup-data');
    const autoFillButton = document.getElementById('autoFillButton');
    const kwhLeituraInput = document.getElementById('kwh_leitura');
    const medidorSelect = document.getElementById('medidor');

    // Carregar dados do elemento setup-data
    const labels = JSON.parse(setupData.dataset.labels);
    const ENABLE_DEBUG_LOGS = JSON.parse(setupData.dataset.enableDebugLogs);
    const hasError = JSON.parse(setupData.dataset.hasError);

    // Mostrar a página do formulário se houver erro
    if (hasError) {
        welcomePage.classList.add('hidden');
        setupFormPage.classList.remove('hidden');
    }

    // Função para abrir o modal de vídeo
    window.openVideoModal = function () {
        const modal = document.getElementById('videoModal');
        modal.classList.remove('hidden');
    };

    // Função para fechar o modal de vídeo
    window.closeVideoModal = function () {
        const modal = document.getElementById('videoModal');
        const iframe = document.getElementById('videoIframe');
        iframe.src = iframe.src; // Reseta o vídeo
        modal.classList.add('hidden');
    };

    // Mostrar formulário ao clicar em "Configurar Agora"
    if (showSetupFormButton) {
        showSetupFormButton.addEventListener('click', () => {
            welcomePage.classList.add('hidden');
            setupFormPage.classList.remove('hidden');
        });
    }

    // Voltar para a página de boas-vindas ao clicar em "Cancelar"
    if (showWelcomePageButton) {
        showWelcomePageButton.addEventListener('click', () => {
            setupFormPage.classList.add('hidden');
            welcomePage.classList.remove('hidden');
        });
    }

    // Função para mostrar o modal de sucesso
    function showSuccessModal() {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-4 max-w-sm w-full text-center">
                <h3 class="text-lg font-semibold mb-4">Sucesso!</h3>
                <p class="text-sm text-gray-700 mb-4">Valores preenchidos com sucesso!</p>
                <button onclick="this.closest('.fixed').remove()" class="bg-blue-500 text-white px-4 py-2 rounded text-sm hover:bg-blue-600">OK</button>
            </div>
        `;
        document.body.appendChild(modal);
    }

    // Função para preencher automaticamente os campos de taxa com dados do JSON
    async function autoFillRates() {
        try {
            const response = await fetch('/cidades/riodejaneiro.json');
            if (!response.ok) throw new Error('Falha ao carregar o arquivo JSON: ' + response.statusText);
            const rates = await response.json();

            // Preencher os campos de input com os preços do JSON
            const inputs = document.querySelectorAll('.auto-fill-input');
            rates.forEach((rate, index) => {
                if (inputs[index]) {
                    inputs[index].value = rate.preco.toFixed(2);
                }
            });

            // Forçar atualização do DOM antes de exibir o modal
            await new Promise(resolve => setTimeout(resolve, 0));

            // Mostrar modal de sucesso após o preenchimento
            showSuccessModal();
        } catch (error) {
            alert('Erro ao preencher as taxas automaticamente: ' + error.message);
            console.error('Erro:', error);
        }
    }

    // Adicionar evento ao botão "Preencher Taxas Light Rio"
    if (autoFillButton) {
        autoFillButton.addEventListener('click', autoFillRates);
    }

    // Função para limitar dígitos do kWh com base no tipo de medidor
    function limitKwhDigits() {
        const maxDigits = parseInt(medidorSelect.value) || 6; // Default para 6
        const maxValue = Math.pow(10, maxDigits) - 1; // Ex.: 9999 para 4 dígitos
        if (kwhLeituraInput.value > maxValue) {
            kwhLeituraInput.value = maxValue;
        }
    }

    // Bloquear caracteres inválidos e limitar dígitos no campo kWh da Leitura Inicial
    if (kwhLeituraInput) {
        kwhLeituraInput.addEventListener('input', (e) => {
            let value = e.target.value.replace(/[^0-9]/g, ''); // Remove não dígitos
            const maxDigits = parseInt(medidorSelect.value) || 6; // Default para 6
            // Remover zeros à esquerda, exceto se o valor for "0"
            if (value !== '0') {
                value = String(parseInt(value, 10)); // Remove zeros à esquerda
            }
            if (value.length > maxDigits) {
                value = value.slice(0, maxDigits); // Trunca para o número máximo de dígitos
            }
            e.target.value = value;
        });

        // Prevenir teclas inválidas (como 'e', '-', ou outros)
        kwhLeituraInput.addEventListener('keydown', (e) => {
            const invalidKeys = ['e', 'E', '-', '+', '.', ','];
            if (invalidKeys.includes(e.key)) {
                e.preventDefault();
            }
        });
    }

    // Atualizar limite de dígitos quando o tipo de medidor mudar
    if (medidorSelect) {
        medidorSelect.addEventListener('change', () => {
            limitKwhDigits();
            // Limpar o campo kWh se o valor atual exceder o novo limite
            if (kwhLeituraInput.value) {
                const maxDigits = parseInt(medidorSelect.value) || 6;
                const maxValue = Math.pow(10, maxDigits) - 1;
                if (parseInt(kwhLeituraInput.value) > maxValue) {
                    kwhLeituraInput.value = maxValue;
                }
            }
        });
    }

    // Validação do formulário no frontend
    if (setupForm) {
        setupForm.addEventListener('submit', (e) => {
            const leituraAtual = document.getElementById('leitura_atual').value;
            const proximaLeitura = document.getElementById('proxima_leitura').value;
            const kwhLeitura = document.getElementById('kwh_leitura').value;
            const precoKwh = document.getElementById('preco_kwh').value;
            const tipoMedidor = document.getElementById('medidor').value;

            // Validar datas
            if (!leituraAtual || !proximaLeitura || new Date(proximaLeitura) <= new Date(leituraAtual)) {
                alert('A data da próxima leitura deve ser posterior à data da última leitura.');
                e.preventDefault();
                return;
            }

            // Validar kWh da leitura
            if (!kwhLeitura || kwhLeitura < 0 || !/^\d+$/.test(kwhLeitura)) {
                alert('O kWh da leitura deve ser um número inteiro não negativo.');
                e.preventDefault();
                return;
            }

            // Validar número de dígitos com base no tipo de medidor
            if (tipoMedidor) {
                const maxDigits = parseInt(tipoMedidor);
                const maxValue = Math.pow(10, maxDigits) - 1;
                if (parseInt(kwhLeitura) > maxValue) {
                    alert(`O kWh da leitura não pode exceder ${maxDigits} dígitos (${maxValue}) para o medidor selecionado.`);
                    e.preventDefault();
                    return;
                }
            }

            // Validar preço do kWh
            if (!precoKwh || precoKwh <= 0) {
                alert('O preço do kWh deve ser maior que 0.');
                e.preventDefault();
                return;
            }

            // Validar taxas de iluminação pública
            const precoInputs = document.querySelectorAll('.auto-fill-input');
            for (let i = 0; i < precoInputs.length; i++) {
                const preco = parseFloat(precoInputs[i].value);
                if (isNaN(preco) || preco < 0) {
                    alert(`O preço para o intervalo ${labels[i]} deve ser maior ou igual a 0.`);
                    e.preventDefault();
                    return;
                }
            }
        });
    }
});