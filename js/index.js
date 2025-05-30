// Variável para habilitar/desabilitar logs de depuração
const ENABLE_DEBUG_LOGS = false;

// Aguarda o carregamento completo do DOM antes de executar os scripts
document.addEventListener('DOMContentLoaded', () => {
    if (ENABLE_DEBUG_LOGS) {
        console.log('Evento DOMContentLoaded disparado para index.php. Inicializando scripts.');
    }

    // Função para ajustar a margem superior do conteúdo principal com base na altura do login-frame
    // Usada exclusivamente na página index.php para alinhar o conteúdo abaixo do login-frame
    function adjustContentMargin() {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Ajustando margem do conteúdo principal.');
        }
        const loginFrame = document.getElementById('loginFrame');
        const mainContent = document.getElementById('mainContent');
        
        if (!loginFrame || !mainContent) {
            if (ENABLE_DEBUG_LOGS) {
                console.error('Erro: loginFrame ou mainContent não encontrados.', { 
                    loginFrame: !!loginFrame, 
                    mainContent: !!mainContent 
                });
            }
            return;
        }

        const loginHeight = loginFrame.offsetHeight;
        if (ENABLE_DEBUG_LOGS) {
            console.log(`Altura do loginFrame: ${loginHeight}px`);
        }

        if (window.innerWidth <= 640) {
            mainContent.style.marginTop = `${loginHeight + 24}px`;
            if (ENABLE_DEBUG_LOGS) {
                console.log(`Tela pequena detectada. Margem ajustada para: ${loginHeight + 24}px`);
            }
        } else {
            mainContent.style.marginTop = '112px';
            if (ENABLE_DEBUG_LOGS) {
                console.log('Tela grande detectada. Margem ajustada para: 112px');
            }
        }
    }

    // Executar ajuste de margem ao carregar, redimensionar e imediatamente
    if (ENABLE_DEBUG_LOGS) {
        console.log('Adicionando listeners para load e resize.');
    }
    window.addEventListener('load', () => {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Evento load disparado.');
        }
        adjustContentMargin();
    });
    window.addEventListener('resize', () => {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Evento resize disparado.');
        }
        adjustContentMargin();
    });
    adjustContentMargin();

    // Função para abrir o modal de imagem
    // Parâmetro: imgElement (HTMLElement) - Elemento de imagem clicado
    // Usada para exibir capturas de tela em um modal na página index.php
    window.openImageModal = function(imgElement) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Abrindo modal de imagem para:', imgElement.src);
        }
        const imageModal = document.getElementById('imageModal');
        const modalImage = document.getElementById('modalImage');

        if (!imageModal || !modalImage) {
            if (ENABLE_DEBUG_LOGS) {
                console.error('Erro: imageModal ou modalImage não encontrados.', { 
                    imageModal: !!imageModal, 
                    modalImage: !!modalImage 
                });
            }
            return;
        }

        modalImage.src = imgElement.src;
        modalImage.className = imgElement.classList.contains('desktop') ? 'desktop' : 'mobile';
        imageModal.classList.remove('hidden', 'opacity-0');
        imageModal.classList.add('opacity-100');
        imageModal.querySelector('div').classList.remove('scale-95');
        imageModal.querySelector('div').classList.add('scale-100');
        if (ENABLE_DEBUG_LOGS) {
            console.log('Modal de imagem aberto com sucesso.');
        }
    };

    // Função para exibir o modal de erro
    // Parâmetro: message (string) - Mensagem de erro a ser exibida
    // Usada em index.php para erros de login; esqueceu_sua_senha.js tem sua própria implementação
    window.showErrorModal = function(message) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('showErrorModal chamado com:', message);
        }
        const errorModal = document.getElementById('errorModal');
        const errorMessage = document.getElementById('errorMessage');
        const closeErrorModalBtn = document.getElementById('closeErrorModal');

        if (!errorModal || !errorMessage || !closeErrorModalBtn) {
            if (ENABLE_DEBUG_LOGS) {
                console.error('Erro: Elementos do modal de erro não encontrados.', { 
                    errorModal: !!errorModal, 
                    errorMessage: !!errorMessage, 
                    closeErrorModalBtn: !!closeErrorModalBtn 
                });
            }
            alert('Erro (Fallback): ' + message); // Fallback simples
            return;
        }

        errorMessage.textContent = message;
        errorModal.classList.remove('hidden', 'opacity-0');
        errorModal.classList.add('opacity-100');
        errorModal.querySelector('div').classList.remove('scale-95');
        errorModal.querySelector('div').classList.add('scale-100');
        if (ENABLE_DEBUG_LOGS) {
            console.log('Modal de erro aberto com mensagem:', message);
        }

        closeErrorModalBtn.addEventListener('click', () => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Botão OK do modal de erro clicado.');
            }
            errorModal.classList.remove('opacity-100');
            errorModal.classList.add('opacity-0');
            errorModal.querySelector('div').classList.remove('scale-100');
            errorModal.querySelector('div').classList.add('scale-95');
            setTimeout(() => {
                errorModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de erro fechado.');
                }
            }, 300);
        }, { once: true });

        errorModal.addEventListener('click', (e) => {
            if (e.target === errorModal) {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Clicado fora do modal de erro.');
                }
                errorModal.classList.remove('opacity-100');
                errorModal.classList.add('opacity-0');
                errorModal.querySelector('div').classList.remove('scale-100');
                errorModal.querySelector('div').classList.add('scale-95');
                setTimeout(() => {
                    errorModal.classList.add('hidden');
                    if (ENABLE_DEBUG_LOGS) {
                        console.log('Modal de erro fechado (clique fora).');
                    }
                }, 300);
            }
        }, { once: true });
    };

    // Função para exibir o modal de sucesso
    // Parâmetro: message (string) - Mensagem de sucesso a ser exibida
    // Usada em index.php para mensagens de sucesso via URL
    window.showSuccessModal = function(message) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('showSuccessModal chamado com:', message);
        }
        const successModal = document.createElement('div');
        successModal.id = 'successModal';
        successModal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300';
        successModal.innerHTML = `
            <div class="bg-white rounded-xl p-6 max-w-md w-full transform scale-95 transition-transform duration-300">
                <h3 class="text-lg font-semibold mb-4 text-gray-800">Sucesso</h3>
                <p class="text-sm text-gray-700 mb-4" id="successMessage">${message}</p>
                <div class="flex justify-end">
                    <button id="closeSuccessModal" class="bg-cyan-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-cyan-700 transition-colors">OK</button>
                </div>
            </div>
        `;
        document.body.appendChild(successModal);
        if (ENABLE_DEBUG_LOGS) {
            console.log('Modal de sucesso criado e adicionado ao DOM.');
        }

        successModal.classList.remove('hidden', 'opacity-0');
        successModal.classList.add('opacity-100');
        successModal.querySelector('div').classList.remove('scale-95');
        successModal.querySelector('div').classList.add('scale-100');
        if (ENABLE_DEBUG_LOGS) {
            console.log('Modal de sucesso aberto.');
        }

        const closeSuccessModalBtn = document.getElementById('closeSuccessModal');
        closeSuccessModalBtn.addEventListener('click', () => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Botão OK do modal de sucesso clicado.');
            }
            successModal.classList.remove('opacity-100');
            successModal.classList.add('opacity-0');
            successModal.querySelector('div').classList.remove('scale-100');
            successModal.querySelector('div').classList.add('scale-95');
            setTimeout(() => {
                successModal.remove();
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de sucesso removido.');
                }
            }, 300);
        }, { once: true });

        successModal.addEventListener('click', (e) => {
            if (e.target === successModal) {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Clicado fora do modal de sucesso.');
                }
                successModal.classList.remove('opacity-100');
                successModal.classList.add('opacity-0');
                successModal.querySelector('div').classList.remove('scale-100');
                successModal.querySelector('div').classList.add('scale-95');
                setTimeout(() => {
                    successModal.remove();
                    if (ENABLE_DEBUG_LOGS) {
                        console.log('Modal de sucesso removido (clique fora).');
                    }
                }, 300);
            }
        }, { once: true });
    };

    // Configuração do modal de login (apenas para telas pequenas)
    // Abre o modal de login em dispositivos móveis
    const loginButton = document.getElementById('loginButton');
    const loginModal = document.getElementById('loginModal');
    const closeLoginModal = document.getElementById('closeLoginModal');

    if (loginButton && loginModal && closeLoginModal) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Elementos do modal de login encontrados.');
        }
        loginButton.addEventListener('click', () => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Botão de login clicado.');
            }
            loginModal.classList.remove('hidden', 'opacity-0');
            loginModal.classList.add('opacity-100');
            loginModal.querySelector('div').classList.remove('scale-95');
            loginModal.querySelector('div').classList.add('scale-100');
            if (ENABLE_DEBUG_LOGS) {
                console.log('Modal de login aberto.');
            }
        });

        closeLoginModal.addEventListener('click', () => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Botão de fechar modal de login clicado.');
            }
            loginModal.classList.remove('opacity-100');
            loginModal.classList.add('opacity-0');
            loginModal.querySelector('div').classList.remove('scale-100');
            loginModal.querySelector('div').classList.add('scale-95');
            setTimeout(() => {
                loginModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de login fechado.');
                }
            }, 300);
        });

        loginModal.addEventListener('click', (e) => {
            if (e.target === loginModal) {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Clicado fora do modal de login.');
                }
                loginModal.classList.remove('opacity-100');
                loginModal.classList.add('opacity-0');
                loginModal.querySelector('div').classList.remove('scale-100');
                loginModal.querySelector('div').classList.add('scale-95');
                setTimeout(() => {
                    loginModal.classList.add('hidden');
                    if (ENABLE_DEBUG_LOGS) {
                        console.log('Modal de login fechado (clique fora).');
                    }
                }, 300);
            }
        });
    } else {
        if (ENABLE_DEBUG_LOGS) {
            console.error('Erro: Elementos do modal de login não encontrados.', { 
                loginButton: !!loginButton, 
                loginModal: !!loginModal, 
                closeLoginModal: !!closeLoginModal 
            });
        }
    }

    // Configuração do modal de imagem
    // Fecha o modal de imagem ao clicar no botão ou fora do conteúdo
    const imageModal = document.getElementById('imageModal');
    const closeImageModal = document.getElementById('closeImageModal');

    if (imageModal && closeImageModal) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Elementos do modal de imagem encontrados.');
        }
        closeImageModal.addEventListener('click', () => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Botão de fechar modal de imagem clicado.');
            }
            imageModal.classList.remove('opacity-100');
            imageModal.classList.add('opacity-0');
            imageModal.querySelector('div').classList.remove('scale-100');
            imageModal.querySelector('div').classList.add('scale-95');
            setTimeout(() => {
                imageModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de imagem fechado.');
                }
            }, 300);
        });

        imageModal.addEventListener('click', (e) => {
            if (e.target === imageModal) {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Clicado fora do modal de imagem.');
                }
                imageModal.classList.remove('opacity-100');
                imageModal.classList.add('opacity-0');
                imageModal.querySelector('div').classList.remove('scale-100');
                imageModal.querySelector('div').classList.add('scale-95');
                setTimeout(() => {
                    imageModal.classList.add('hidden');
                    if (ENABLE_DEBUG_LOGS) {
                        console.log('Modal de imagem fechado (clique fora).');
                    }
                }, 300);
            }
        });
    } else {
        if (ENABLE_DEBUG_LOGS) {
            console.error('Erro: Elementos do modal de imagem não encontrados.', { 
                imageModal: !!imageModal, 
                closeImageModal: !!closeImageModal 
            });
        }
    }

    // Configuração do botão de assinatura
    // Redireciona para a página de cadastro ao clicar
    const subscribeButton = document.getElementById('subscribeButton');
    if (subscribeButton) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Botão de assinatura encontrado.');
        }
        subscribeButton.addEventListener('click', () => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Botão de assinatura clicado. Redirecionando para cadastro.php.');
            }
            window.location.href = 'cadastro.php';
        });
    } else {
        if (ENABLE_DEBUG_LOGS) {
            console.error('Erro: Botão de assinatura (subscribeButton) não encontrado.');
        }
    }

    // Configuração das animações de entrada
    // Aplica animações suaves aos elementos com classes animate-slide-up e animate-fade-in
    function setupEntryAnimations() {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Configurando animações de entrada.');
        }
        const animateElements = document.querySelectorAll('.animate-slide-up, .animate-fade-in');
        animateElements.forEach((el, index) => {
            if (ENABLE_DEBUG_LOGS) {
                console.log(`Aplicando animação ao elemento ${index}:`, el);
            }
            el.style.opacity = '0';
            el.style.transform = el.classList.contains('animate-slide-up') ? 'translateY(20px)' : 'none';
            setTimeout(() => {
                el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
                if (ENABLE_DEBUG_LOGS) {
                    console.log(`Animação aplicada ao elemento ${index}.`);
                }
            }, index * 100);
        });
    }
    setupEntryAnimations();

    // Verificar mensagens de erro ou sucesso para exibir
    // Usado em index.php para erros de login e mensagens de sucesso via URL
    const errorMessageContainer = document.getElementById('error-message-container');
    const errorMessage = errorMessageContainer?.dataset.errorMessage;
    if (errorMessage && window.innerWidth > 640) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Erro detectado (desktop):', errorMessage);
        }
        window.showErrorModal(errorMessage);
    } else if (errorMessage && window.innerWidth <= 640) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Erro detectado (mobile):', errorMessage);
        }
        const loginModal = document.getElementById('loginModal');
        if (loginModal) {
            loginModal.classList.remove('hidden', 'opacity-0');
            loginModal.classList.add('opacity-100');
            loginModal.querySelector('div').classList.remove('scale-95');
            loginModal.querySelector('div').classList.add('scale-100');
            if (ENABLE_DEBUG_LOGS) {
                console.log('Modal de login aberto para exibir erro (mobile).');
            }
            window.showErrorModal(errorMessage);
        } else {
            if (ENABLE_DEBUG_LOGS) {
                console.error('Erro: loginModal não encontrado para exibir erro em mobile.');
            }
        }
    }

    const successMessage = new URLSearchParams(window.location.search).get('success');
    if (successMessage && window.innerWidth > 640) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Sucesso detectado (desktop):', successMessage);
        }
        window.showSuccessModal(decodeURIComponent(successMessage));
    } else if (successMessage && window.innerWidth <= 640) {
        if (ENABLE_DEBUG_LOGS) {
            console.log('Sucesso detectado (mobile):', successMessage);
        }
        const loginModal = document.getElementById('loginModal');
        if (loginModal) {
            loginModal.classList.remove('hidden', 'opacity-0');
            loginModal.classList.add('opacity-100');
            loginModal.querySelector('div').classList.remove('scale-95');
            loginModal.querySelector('div').classList.add('scale-100');
            if (ENABLE_DEBUG_LOGS) {
                console.log('Modal de login aberto para exibir sucesso (mobile).');
            }
            window.showSuccessModal(decodeURIComponent(successMessage));
        } else {
            if (ENABLE_DEBUG_LOGS) {
                console.error('Erro: loginModal não encontrado para exibir sucesso em mobile.');
            }
        }
    }

    // Adiciona listener para o evento de submit do formulário de login, para depuração
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Formulário de login submetido.', {
                    email: loginForm.querySelector('#mail')?.value || 'Nenhum e-mail fornecido',
                    password: loginForm.querySelector('#password')?.value ? '[SENHA OCULTA]' : 'Nenhuma senha fornecida'
                });
            }
        });
    } else {
        if (ENABLE_DEBUG_LOGS) {
            console.error('Erro: Formulário de login (loginForm) não encontrado.');
        }
    }

    // Adiciona listener para o evento de submit do formulário de login no modal, para depuração
    const loginModalForm = document.getElementById('loginModalForm');
    if (loginModalForm) {
        loginModalForm.addEventListener('submit', (e) => {
            if (ENABLE_DEBUG_LOGS) {
                console.log('Formulário de login no modal submetido.', {
                    email: loginModalForm.querySelector('#modalMail')?.value || 'Nenhum e-mail fornecido',
                    password: loginModalForm.querySelector('#modalPassword')?.value ? '[SENHA OCULTA]' : 'Nenhuma senha fornecida'
                });
            }
        });
    } else {
        if (ENABLE_DEBUG_LOGS) {
            console.error('Erro: Formulário de login no modal (loginModalForm) não encontrado.');
        }
    }

    if (ENABLE_DEBUG_LOGS) {
        console.log('Scripts de index.js inicializados com sucesso.');
    }
});