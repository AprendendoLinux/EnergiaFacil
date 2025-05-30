// Variável para habilitar/desabilitar logs de depuração
const ENABLE_DEBUG_LOGS = false;

// Funções de validação
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    const re = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&^#()_+\-=\[\]{}|;:,.<>])[A-Za-z\d@$!%*?&^#()_+\-=\[\]{}|;:,.<>]{8,}$/;
    return re.test(password);
}

function validateCPF(cpf) {
    // Remove caracteres não numéricos
    cpf = cpf.replace(/[^0-9]/g, '');

    // Verifica se tem 11 dígitos
    if (cpf.length !== 11 || !/^\d+$/.test(cpf)) {
        return false;
    }

    // Verifica se todos os dígitos são iguais
    if (/^(\d)\1{10}$/.test(cpf)) {
        return false;
    }

    // Cálculo do primeiro dígito verificador
    let sum = 0;
    for (let i = 0; i < 9; i++) {
        sum += parseInt(cpf[i]) * (10 - i);
    }
    let remainder = sum % 11;
    let digit1 = (remainder < 2) ? 0 : 11 - remainder;

    if (parseInt(cpf[9]) !== digit1) {
        return false;
    }

    // Cálculo do segundo dígito verificador
    sum = 0;
    for (let i = 0; i < 10; i++) {
        sum += parseInt(cpf[i]) * (11 - i);
    }
    remainder = sum % 11;
    let digit2 = (remainder < 2) ? 0 : 11 - remainder;

    return parseInt(cpf[10]) === digit2;
}

// Função para validar o formulário
function validateForm() {
    const form = document.getElementById('cadastroForm');
    if (!form) {
        if (ENABLE_DEBUG_LOGS) {
            console.error('Formulário cadastroForm não encontrado.');
        }
        return false;
    }

    const name = form.querySelector('#name').value.trim();
    const cpf = form.querySelector('#cpf').value.replace(/[^0-9]/g, '');
    const mail = form.querySelector('#mail').value.trim();
    const password = form.querySelector('#password').value;
    const confirmPassword = form.querySelector('#confirm_password').value;

    let isValid = true;

    // Validar Nome
    const nameError = form.querySelector('#nameError');
    if (!name) {
        nameError.classList.remove('hidden');
        isValid = false;
    } else {
        nameError.classList.add('hidden');
    }

    // Validar CPF
    const cpfError = form.querySelector('#cpfError');
    if (!validateCPF(cpf)) {
        cpfError.classList.remove('hidden');
        isValid = false;
    } else {
        cpfError.classList.add('hidden');
    }

    // Validar E-mail
    const mailError = form.querySelector('#mailError');
    if (!mail || !validateEmail(mail)) {
        mailError.classList.remove('hidden');
        isValid = false;
    } else {
        mailError.classList.add('hidden');
    }

    // Validar Senha
    const passwordError = form.querySelector('#passwordError');
    if (!validatePassword(password)) {
        passwordError.classList.remove('hidden');
        isValid = false;
    } else {
        passwordError.classList.add('hidden');
    }

    // Validar Confirmação de Senha
    const confirmPasswordError = form.querySelector('#confirmPasswordError');
    if (password !== confirmPassword) {
        confirmPasswordError.classList.remove('hidden');
        isValid = false;
    } else {
        confirmPasswordError.classList.add('hidden');
    }

    return isValid;
}

// Função para mostrar o modal
function showModal(title, message, isSuccess = false) {
    const modal = document.getElementById('messageModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    modalTitle.textContent = isSuccess ? 'Sucesso' : 'Erro';
    modalMessage.textContent = message;
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.classList.remove('opacity-0');
        modal.classList.add('opacity-100');
    }, 10);
}

// Função para fechar o modal
function closeModal() {
    const modal = document.getElementById('messageModal');
    modal.classList.remove('opacity-100');
    modal.classList.add('opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

document.addEventListener('DOMContentLoaded', () => {
    if (ENABLE_DEBUG_LOGS) {
        console.log('Scripts de cadastro.js inicializados.');
    }

    // Máscara para CPF
    $(document).ready(function() {
        $('#cpf').mask('000.000.000-00', { reverse: false });
    });

    // Evento para fechar o modal ao clicar em OK
    const closeModalBtn = document.getElementById('closeModal');
    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', closeModal);
    }

    // Mostrar mensagem de erro ao carregar a página
    const messageContainer = document.getElementById('message-container');
    if (messageContainer) {
        const errorMessage = messageContainer.dataset.errorMessage;
        if (errorMessage) {
            showModal('Erro', errorMessage);
        }
    }

    // Validação do formulário no submit
    const cadastroForm = document.getElementById('cadastroForm');
    if (cadastroForm) {
        cadastroForm.addEventListener('submit', (e) => {
            if (!validateForm()) {
                e.preventDefault();
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Validação do formulário falhou.');
                }
            } else {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Formulário validado com sucesso, enviando...');
                }
            }
        });
    }
});