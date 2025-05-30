// Variável para habilitar/desabilitar logs de depuração
const ENABLE_DEBUG_LOGS = false;

// Aguarda o carregamento completo do DOM antes de executar os scripts
document.addEventListener('DOMContentLoaded', () => {
    if (ENABLE_DEBUG_LOGS) {
        console.log('Evento DOMContentLoaded disparado para esqueceu_sua_senha.php. Inicializando scripts.');
    }

    // Função para exibir o modal de erro
    // Parâmetro: message (string) - Mensagem de erro a ser exibida no modal
    function showErrorModal(message) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Função showErrorModal chamada com mensagem:', message);
        }

        // Obtém os elementos do modal de erro
        const errorModal = document.getElementById('errorModal');
        const errorMessage = document.getElementById('errorMessage');
        const closeErrorModalBtn = document.getElementById('closeErrorModal');

        // Verifica se os elementos necessários estão presentes
        if (!errorModal || !errorMessage || !closeErrorModalBtn) {
            if (ENABLE_DEBUG_LOGS) {
                console.error('Erro: Elementos do modal de erro não encontrados.', {
                    errorModal: !!errorModal,
                    errorMessage: !!errorMessage,
                    closeErrorModalBtn: !!closeErrorModalBtn
                });
            }
            // Fallback usando alert caso o modal não esteja disponível
            alert('Erro (Fallback): ' + message);
            return;
        }

        if (ENABLE_DEBUG_LOGS) {
            console.log('Elementos do modal de erro encontrados. Configurando conteúdo.');
        }

        // Define a mensagem de erro no modal
        errorMessage.textContent = message;

        // Exibe o modal com animação
        errorModal.classList.remove('hidden', 'opacity-0');
        errorModal.classList.add('opacity-100');
        errorModal.querySelector('div').classList.remove('scale-95');
        errorModal.querySelector('div').classList.add('scale-100');

        if (ENABLE_DEBUG_LOGS) {
            console.log('Modal de erro exibido com sucesso.');
        }

        // Configura o evento de clique no botão "OK" para fechar o modal
        closeErrorModalBtn.addEventListener('click', () => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Botão "OK" do modal de erro clicado.');
            }
            // Inicia a animação de fechamento
            errorModal.classList.remove('opacity-100');
            errorModal.classList.add('opacity-0');
            errorModal.querySelector('div').classList.remove('scale-100');
            errorModal.querySelector('div').classList.add('scale-95');

            // Oculta o modal após a animação
            setTimeout(() => {
                errorModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de erro fechado após animação.');
                }
            }, 300);
        }, { once: true });

        // Configura o evento de clique fora do modal para fechá-lo
        errorModal.addEventListener('click', (e) => {
            if (e.target === errorModal) {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Clicado fora do conteúdo do modal de erro.');
                }
                // Inicia a animação de fechamento
                errorModal.classList.remove('opacity-100');
                errorModal.classList.add('opacity-0');
                errorModal.querySelector('div').classList.remove('scale-100');
                errorModal.querySelector('div').classList.add('scale-95');

                // Oculta o modal após a animação
                setTimeout(() => {
                    errorModal.classList.add('hidden');
                    if (ENABLE_DEBUG_LOGS) {
                        console.log('Modal de erro fechado (clique fora).');
                    }
                }, 300);
            }
        }, { once: true });
    }

    // Função para verificar e exibir mensagens de erro na inicialização
    // Verifica o elemento error-message-container para mensagens de erro definidas pelo PHP
    function checkErrorMessages() {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Verificando mensagens de erro na inicialização.');
        }

        // Obtém o contêiner de mensagens de erro
        const errorMessageContainer = document.getElementById('error-message-container');
        if (!errorMessageContainer) {
            if (ENABLE_DEBUG_LOGS) {
                console.error('Erro: Elemento error-message-container não encontrado.');
            }
            return;
        }

        // Obtém a mensagem de erro do atributo data-error-message
        const errorMessage = errorMessageContainer.dataset.errorMessage;

        if (ENABLE_DEBUG_LOGS) {
            console.log('Mensagem de erro encontrada:', errorMessage || 'Nenhuma mensagem de erro.');
        }

        // Exibe o modal de erro se houver uma mensagem
        if (errorMessage) {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Exibindo modal de erro com mensagem:', errorMessage);
            }
            showErrorModal(errorMessage);
        }
    }

    // Executa a verificação de mensagens de erro ao carregar a página
    if (ENABLE_DEBUG_LOGS) {
        console.log('Iniciando verificação de mensagens de erro.');
    }
    checkErrorMessages();

    // Adiciona listener para o evento de submit do formulário, para depuração
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', (e) => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Formulário de recuperação de senha submetido.', {
                    email: form.querySelector('#mail')?.value || 'Nenhum e-mail fornecido'
                });
            }
        });
    } else {
        if (ENABLE_DEBUG_LOGS) {
            console.error('Erro: Formulário não encontrado na página.');
        }
    }

    if (ENABLE_DEBUG_LOGS) {
        console.log('Scripts de esqueceu_sua_senha.js inicializados com sucesso.');
    }
});