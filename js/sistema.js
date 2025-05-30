const ENABLE_DEBUG_LOGS = false;

function showErrorModal(message) {
    const errorModal = document.getElementById('errorModal');
    if (!errorModal) {
        console.error('Modal de erro não encontrado. Usando fallback.');
        alert('Erro (Fallback): ' + message);
        return;
    }
    const errorMessage = document.getElementById('errorMessage');
    if (errorMessage) {
        errorMessage.textContent = message;
    } else {
        console.error('Elemento errorMessage não encontrado.');
        errorModal.innerHTML = `<p>${message}</p><div class="mt-4 flex justify-end"><button id="closeErrorModal" class="bg-red-500 text-white px-3 py-2 rounded text-sm hover:bg-red-600">OK</button></div>`;
    }
    errorModal.classList.remove('hidden');
    const modalContent = errorModal.querySelector('.transform');
    if (modalContent) {
        modalContent.style.transform = 'scale(1)';
    }

    const closeErrorModal = document.getElementById('closeErrorModal');
    if (closeErrorModal) {
        closeErrorModal.addEventListener('click', () => {
            errorModal.classList.add('hidden');
            if (ENABLE_DEBUG_LOGS) {
                console.log('Modal de erro fechado.');
            }
        });
    } else {
        console.error('Botão closeErrorModal não encontrado após criação dinâmica.');
    }
}

function showSuccessModal(message) {
    const successModal = document.getElementById('successModal');
    if (!successModal) {
        console.error('Modal de sucesso não encontrado.');
        alert('Sucesso (Fallback): ' + message);
        return;
    }
    const successMessage = document.getElementById('successMessage');
    if (successMessage) {
        successMessage.textContent = message;
    } else {
        console.error('Elemento successMessage não encontrado.');
        successModal.innerHTML = `<p>${message}</p><div class="mt-4 flex justify-end"><button id="closeSuccessModal" class="bg-green-500 text-white px-3 py-2 rounded text-sm hover:bg-green-600">OK</button></div>`;
    }
    successModal.classList.remove('hidden');
    const modalContent = successModal.querySelector('.transform');
    if (modalContent) {
        modalContent.style.transform = 'scale(1)';
    }

    const closeSuccessModal = document.getElementById('closeSuccessModal');
    if (closeSuccessModal) {
        closeSuccessModal.addEventListener('click', () => {
            successModal.classList.add('hidden');
            if (ENABLE_DEBUG_LOGS) {
                console.log('Modal de sucesso fechado.');
            }
            location.reload(); // Recarregar a página após fechar o modal
        });
    } else {
        console.error('Botão closeSuccessModal não encontrado após criação dinâmica.');
    }
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    const re = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&^#()_+\-=\[\]{}|;:,.<>])[A-Za-z\d@$!%*?&^#()_+\-=\[\]{}|;:,.<>]{8,}$/;
    return re.test(password);
}

function validateForm(formId, isEdit = false) {
    const form = document.getElementById(formId);
    if (!form) {
        if (ENABLE_DEBUG_LOGS) {
            console.error(`Formulário ${formId} não encontrado.`);
        }
        return false;
    }
    const name = form.querySelector('#' + (isEdit ? 'edit_name' : 'name'))?.value.trim();
    const mail = form.querySelector('#' + (isEdit ? 'edit_mail' : 'mail'))?.value.trim();
    const password = isEdit ? form.querySelector('#edit_password')?.value : '';
    const confirmPassword = isEdit ? form.querySelector('#edit_confirm_password')?.value : '';
    const medidor = isEdit ? form.querySelector('#edit_medidor')?.value : '';

    let isValid = true;

    // Validar Nome
    const nameError = form.querySelector('#' + (isEdit ? 'editNameError' : 'nameError'));
    if (!name) {
        nameError.classList.remove('hidden');
        isValid = false;
    } else {
        nameError.classList.add('hidden');
    }

    // Validar E-mail
    const mailError = form.querySelector('#' + (isEdit ? 'editMailError' : 'mailError'));
    if (!mail || !validateEmail(mail)) {
        mailError.classList.remove('hidden');
        isValid = false;
    } else {
        mailError.classList.add('hidden');
    }

    // Validar Senha e Medidor apenas no modo de edição
    if (isEdit) {
        const medidorError = form.querySelector('#tipoMedidorError');
        if (!medidor) {
            medidorError.classList.remove('hidden');
            isValid = false;
        } else {
            medidorError.classList.add('hidden');
        }

        const passwordError = form.querySelector('#editPasswordError');
        const confirmPasswordError = form.querySelector('#editConfirmPasswordError');
        if (password) {
            if (!validatePassword(password)) {
                passwordError.classList.remove('hidden');
                isValid = false;
            } else {
                passwordError.classList.add('hidden');
            }

            if (password !== confirmPassword) {
                confirmPasswordError.classList.remove('hidden');
                isValid = false;
            } else {
                confirmPasswordError.classList.add('hidden');
            }
        } else {
            passwordError.classList.add('hidden');
            confirmPasswordError.classList.add('hidden');
        }
    }

    return isValid;
}

function validateAlterarSenhaForm(formId) {
    const form = document.getElementById(formId);
    if (!form) {
        if (ENABLE_DEBUG_LOGS) {
            console.error(`Formulário ${formId} não encontrado.`);
        }
        return false;
    }
    const currentPassword = form.querySelector('#current_password').value;
    const newPassword = form.querySelector('#new_password').value;
    const confirmNewPassword = form.querySelector('#confirm_new_password').value;

    let isValid = true;

    // Validar Senha Atual
    const currentPasswordError = form.querySelector('#currentPasswordError');
    if (!currentPassword) {
        currentPasswordError.classList.remove('hidden');
        isValid = false;
    } else {
        currentPasswordError.classList.add('hidden');
    }

    // Validar Nova Senha
    const newPasswordError = form.querySelector('#newPasswordError');
    if (!validatePassword(newPassword)) {
        newPasswordError.classList.remove('hidden');
        isValid = false;
    } else {
        newPasswordError.classList.add('hidden');
    }

    // Validar Confirmação da Nova Senha
    const confirmNewPasswordError = form.querySelector('#confirmNewPasswordError');
    if (newPassword !== confirmNewPassword) {
        confirmNewPasswordError.classList.remove('hidden');
        isValid = false;
    } else {
        confirmNewPasswordError.classList.add('hidden');
    }

    return isValid;
}

document.addEventListener('DOMContentLoaded', () => {
    if (ENABLE_DEBUG_LOGS) {
        console.log('DOM completamente carregado em sistema.js.');
    }

    const inputValor = document.getElementById('kwh_atual');

    // Função para mostrar o modal de sucesso
    function showClassesSuccessModal() {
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
    async function autoFillClassesRates() {
        try {
            const response = await fetch('/cidades/riodejaneiro.json');
            if (!response.ok) throw new Error('Falha ao carregar o arquivo JSON: ' + response.statusText);
            const rates = await response.json();

            // Preencher os campos de input com os preços do JSON
            const inputs = document.querySelectorAll('#editClassesModalForm input[name^="preco["]');
            rates.forEach((rate, index) => {
                if (inputs[index]) {
                    inputs[index].value = rate.preco.toFixed(2);
                }
            });

            // Forçar atualização do DOM antes de exibir o modal
            await new Promise(resolve => setTimeout(resolve, 0));

            // Mostrar modal de sucesso após o preenchimento
            showClassesSuccessModal();
        } catch (error) {
            showErrorModal('Erro ao preencher as taxas automaticamente: ' + error.message);
            if (ENABLE_DEBUG_LOGS) {
                console.error('Erro ao preencher taxas:', error);
            }
        }
    }

    // Adicionar evento ao botão "Atualizar" no modal de edição de classes
    const autoFillClassesButton = document.getElementById('autoFillClassesButton');
    if (autoFillClassesButton) {
        autoFillClassesButton.addEventListener('click', autoFillClassesRates);
    }

    // Quando sair do input, valida se está acima do max
    inputValor.addEventListener('blur', function () {
        const valor = parseInt(this.value, 10);
        const tipo = document.getElementById('tipo_medidor').value;
        const max = parseInt('9'.repeat(tipo), 10);

        if (valor > max) {
            this.value = max; // Corrige o valor
        }
    });

    const inputCilco = document.getElementById('edit_kwh_leitura');

    // Quando sair do input, valida se está acima do max
    inputCilco.addEventListener('blur', function () {
        const valor = parseInt(this.value, 10);
        const tipo = document.getElementById('tipo_medidor').value;
        const max = parseInt('9'.repeat(tipo), 10);

        if (valor > max) {
            this.value = max; // Corrige o valor
        }
    });

    const inputCilcoNovo = document.getElementById('novo_kwh_leitura');

    // Quando sair do input, valida se está acima do max
    inputCilcoNovo.addEventListener('blur', function () {
        const valor = parseInt(this.value, 10);
        const tipo = document.getElementById('tipo_medidor').value;
        const max = parseInt('9'.repeat(tipo), 10);

        if (valor > max) {
            this.value = max; // Corrige o valor
        }
    });

    // Modal de Usuários
    const usuariosModal = document.getElementById('usuariosModal');
    if (usuariosModal) {
        const openUsuariosModal = document.getElementById('openUsuariosModal');
        if (openUsuariosModal) {
            openUsuariosModal.addEventListener('click', () => {
                usuariosModal.classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Usuários aberto.');
                }
            });
        } else if (ENABLE_DEBUG_LOGS) {
            console.warn('Botão openUsuariosModal não encontrado.');
        }

        const closeUsuariosModal = document.getElementById('closeUsuariosModal');
        if (closeUsuariosModal) {
            closeUsuariosModal.addEventListener('click', () => {
                usuariosModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Usuários fechado.');
                }
            });
        }

        const openCadastrarUsuarioModal = document.getElementById('openCadastrarUsuarioModal');
        if (openCadastrarUsuarioModal) {
            openCadastrarUsuarioModal.addEventListener('click', () => {
                usuariosModal.classList.add('hidden');
                document.getElementById('cadastrarUsuarioModal').classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Cadastro de Usuário aberto.');
                }
            });
        }

        const closeCadastrarUsuarioModal = document.getElementById('closeCadastrarUsuarioModal');
        if (closeCadastrarUsuarioModal) {
            closeCadastrarUsuarioModal.addEventListener('click', () => {
                document.getElementById('cadastrarUsuarioModal').classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Cadastro de Usuário fechado.');
                }
            });
        }

        const openEditarUsuariosModal = document.getElementById('openEditarUsuariosModal');
        if (openEditarUsuariosModal) {
            openEditarUsuariosModal.addEventListener('click', () => {
                usuariosModal.classList.add('hidden');
                document.getElementById('editarUsuariosModal').classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Edição de Usuários aberto.');
                }
            });
        }

        const closeEditarUsuariosModal = document.getElementById('closeEditarUsuariosModal');
        if (closeEditarUsuariosModal) {
            closeEditarUsuariosModal.addEventListener('click', () => {
                document.getElementById('editarUsuariosModal').classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Edição de Usuários fechado.');
                }
            });
        }
    }

    // Formulário de Cadastro de Usuário
    const cadastrarUsuarioForm = document.getElementById('cadastrarUsuarioForm');
    if (cadastrarUsuarioForm) {
        cadastrarUsuarioForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!validateForm('cadastrarUsuarioForm')) {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Validação do formulário de cadastro falhou.');
                }
                return;
            }

            const formData = new FormData(cadastrarUsuarioForm);
            const submitButton = cadastrarUsuarioForm.querySelector('#submitCadastrarUsuario');
            submitButton.disabled = true;

            try {
                const response = await fetch('usuarios.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error(`Erro HTTP: ${response.status} ${response.statusText}`);
                }

                // Ler o corpo da resposta como texto primeiro
                const responseText = await response.text();
                let result;

                try {
                    result = JSON.parse(responseText);
                } catch (jsonError) {
                    if (ENABLE_DEBUG_LOGS) {
                        console.error('Erro ao parsear JSON:', jsonError);
                        console.log('Resposta bruta do servidor:', responseText);
                    }
                    throw new Error('Resposta do servidor não é um JSON válido.');
                }

                if (result.success) {
                    showSuccessModal(result.message);
                    cadastrarUsuarioForm.reset();
                    document.getElementById('cadastrarUsuarioModal').classList.add('hidden');
                } else {
                    showErrorModal(result.message);
                }
            } catch (error) {
                showErrorModal('Erro ao processar a solicitação: ' + error.message);
                if (ENABLE_DEBUG_LOGS) {
                    console.error('Erro ao enviar formulário de cadastro:', error);
                }
            } finally {
                submitButton.disabled = false;
            }
        });
    }

    // Formulário de Edição de Usuário
    const editarUsuarioForm = document.getElementById('editarUsuarioForm');
    if (editarUsuarioForm) {
        editarUsuarioForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!validateForm('editarUsuarioForm', true)) {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Validação do formulário de edição falhou.');
                }
                return;
            }

            const formData = new FormData(editarUsuarioForm);
            try {
                const response = await fetch('usuarios.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    showSuccessModal(result.message);
                } else {
                    showErrorModal(result.message);
                }
            } catch (error) {
                showErrorModal('Erro ao processar a solicitação: ' + error.message);
                if (ENABLE_DEBUG_LOGS) {
                    console.error('Erro ao enviar formulário de edição:', error);
                }
            }
        });
    }

    // Formulário de Alteração de Senha
    const alterarSenhaForm = document.getElementById('alterarSenhaForm');
    if (alterarSenhaForm) {
        alterarSenhaForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!validateAlterarSenhaForm('alterarSenhaForm')) {
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Validação do formulário de alteração de senha falhou.');
                }
                return;
            }

            const formData = new FormData(alterarSenhaForm);
            try {
                const response = await fetch('usuarios.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    showSuccessModal(result.message);
                } else {
                    showErrorModal(result.message);
                }
            } catch (error) {
                showErrorModal('Erro ao processar a solicitação: ' + error.message);
                if (ENABLE_DEBUG_LOGS) {
                    console.error('Erro ao enviar formulário de alteração de senha:', error);
                }
            }
        });
    }

    // Botões de Edição de Usuário
    const editUsuarioBtns = document.querySelectorAll('.editUsuarioBtn');
    editUsuarioBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const userId = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const mail = btn.getAttribute('data-mail');

            const editUserId = document.getElementById('edit_user_id');
            const editName = document.getElementById('edit_name');
            const editMail = document.getElementById('edit_mail');
            const editPassword = document.getElementById('edit_password');
            const editConfirmPassword = document.getElementById('edit_confirm_password');

            if (editUserId && editName && editMail && editPassword && editConfirmPassword) {
                editUserId.value = userId;
                editName.value = name;
                editMail.value = mail;
                editPassword.value = '';
                editConfirmPassword.value = '';
                document.getElementById('editarUsuarioModal').classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log(`Modal de edição de usuário aberto para ID: ${userId}`);
                }
            } else {
                if (ENABLE_DEBUG_LOGS) {
                    console.error('Campos de edição de usuário não encontrados.');
                }
            }
        });
    });

    const closeEditarUsuarioModal = document.getElementById('closeEditarUsuarioModal');
    if (closeEditarUsuarioModal) {
        closeEditarUsuarioModal.addEventListener('click', () => {
            document.getElementById('editarUsuarioModal').classList.add('hidden');
            if (ENABLE_DEBUG_LOGS) {
                console.log('Modal de edição de usuário fechado.');
            }
        });
    }

    const deleteAfericaoBtns = document.querySelectorAll('.deleteAfericaoBtn');
    deleteAfericaoBtns.forEach(btn => {
        btn.addEventListener('click', async () => {
            const leituraId = btn.getAttribute('data-id');
            const row = btn.closest('tr');
            const dataAfericao = row.querySelector('td:first-child').textContent;
            const dataFormatada = dataAfericao.split('/').reverse().join('-'); // Converte DD/MM/YYYY para YYYY-MM-DD
            const ultimaAfericao = Array.from(document.querySelectorAll('#historicoModal tbody tr td:first-child'))
                .map(td => td.textContent.split('/').reverse().join('-'))
                .sort()
                .pop(); // Pega a data mais recente

            const isNotLast = dataFormatada !== ultimaAfericao;

            const showConfirmModal = (message, onConfirm) => {
                const modal = document.createElement('div');
                modal.id = 'confirmDeleteModal';
                modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[1000]';
                modal.innerHTML = `
                    <div class="bg-white p-4 sm:p-6 rounded-lg shadow-lg max-w-md w-full transform transition-transform">
                        <div class="flex items-center mb-4">
                            <svg class="w-6 h-6 text-yellow-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01"></path>
                            </svg>
                            <h2 class="text-lg sm:text-xl font-semibold text-yellow-700">Confirmação</h2>
                        </div>
                        <p class="text-sm sm:text-base text-gray-700">${message}</p>
                        <div class="mt-4 sm:mt-6 flex justify-end space-x-2">
                            <button id="cancelConfirmModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                            <button id="okConfirmModal" class="bg-yellow-500 text-white px-3 py-2 rounded text-sm hover:bg-yellow-600">OK</button>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);

                const cancelBtn = modal.querySelector('#cancelConfirmModal');
                const okBtn = modal.querySelector('#okConfirmModal');

                cancelBtn.addEventListener('click', () => {
                    modal.remove();
                    if (ENABLE_DEBUG_LOGS) {
                        console.log('Exclusão de aferição cancelada.');
                    }
                });

                okBtn.addEventListener('click', () => {
                    modal.remove();
                    onConfirm();
                });
            };

            const deleteAfericao = async () => {
                const formData = new FormData();
                formData.append('action', 'excluir');
                formData.append('leitura_id', leituraId);
                if (isNotLast) {
                    formData.append('delete_subsequent', 'true');
                }

                try {
                    const response = await fetch('afericao.php', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const result = await response.json();
                    if (result.success) {
                        showSuccessModal(result.message);
                    } else {
                        showErrorModal(result.message || 'Erro ao excluir aferição.');
                    }
                } catch (error) {
                    showErrorModal('Erro ao excluir aferição: ' + error.message);
                    if (ENABLE_DEBUG_LOGS) {
                        console.error('Erro ao excluir aferição:', error);
                    }
                }
            };

            if (isNotLast) {
                showConfirmModal(
                    'Excluir esta aferição também excluirá todas as aferições posteriores a ' + dataAfericao + '. Deseja continuar?',
                    deleteAfericao
                );
            } else {
                showConfirmModal(
                    'Tem certeza que deseja excluir esta aferição?',
                    deleteAfericao
                );
            }
        });
    });

    // Botões de Exclusão de Usuário
    const deleteUsuarioBtns = document.querySelectorAll('.deleteUsuarioBtn');
    deleteUsuarioBtns.forEach(btn => {
        btn.addEventListener('click', async () => {
            const userId = btn.getAttribute('data-id');
            if (parseInt(userId) === parseInt(loggedUserId)) {
                showErrorModal('Você não pode excluir sua própria conta.');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Tentativa de autoexclusão bloqueada para userId:', userId);
                }
                return;
            }
            if (confirm('Tem certeza que deseja excluir este usuário?')) {
                const formData = new FormData();
                formData.append('action', 'excluir');
                formData.append('id', userId);

                try {
                    const response = await fetch('usuarios.php', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    if (data.success) {
                        showSuccessModal('Usuário excluído com sucesso.');
                        const usuarioItem = btn.closest('.usuario-item');
                        if (usuarioItem) {
                            usuarioItem.remove();
                        }
                    } else {
                        showErrorModal(data.message || 'Erro ao excluir usuário.');
                    }
                } catch (error) {
                    showErrorModal('Erro ao excluir usuário: ' + error.message);
                    if (ENABLE_DEBUG_LOGS) {
                        console.error('Erro ao excluir usuário:', error);
                    }
                }
            }
        });
    });

    // Filtro de Usuários
    const searchEmail = document.getElementById('searchEmail');
    const usuariosList = document.getElementById('usuariosList');
    if (searchEmail && usuariosList) {
        searchEmail.addEventListener('input', () => {
            const filter = searchEmail.value.toLowerCase();
            const usuarios = usuariosList.querySelectorAll('.usuario-item');
            usuarios.forEach(usuario => {
                const email = usuario.getAttribute('data-email').toLowerCase();
                usuario.style.display = email.includes(filter) ? '' : 'none';
            });
            if (ENABLE_DEBUG_LOGS) {
                console.log(`Filtrando usuários com termo: ${filter}`);
            }
        });
    }

    // Formulário de Aferição
    const formAfericao = document.getElementById('formAfericao');
    const kwhAtualInput = document.getElementById('kwh_atual');
    const tipoMedidorInput = document.getElementById('tipo_medidor');

    if (kwhAtualInput && tipoMedidorInput) {
        kwhAtualInput.addEventListener('input', (e) => {
            let value = e.target.value.replace(/[^0-9]/g, '');
            const maxDigits = parseInt(tipoMedidorInput.value) || 6;
            if (value !== '0') {
                value = String(parseInt(value, 10) || 0);
            }
            if (value.length > maxDigits) {
                value = value.slice(0, maxDigits);
            }
            e.target.value = value;

            const kwhError = document.getElementById('kwhError');
            if (kwhError) {
                if (value.length > maxDigits) {
                    kwhError.textContent = `O valor de kWh deve ter no máximo ${maxDigits} dígitos.`;
                    kwhError.classList.remove('hidden');
                } else {
                    kwhError.classList.add('hidden');
                }
            }
        });

        kwhAtualInput.addEventListener('keydown', (e) => {
            const invalidKeys = ['e', 'E', '-', '+', '.', ','];
            if (invalidKeys.includes(e.key)) {
                e.preventDefault();
            }
        });

        kwhAtualInput.addEventListener('blur', function () {
            const valor = parseInt(this.value, 10) || 0;
            const maxDigits = parseInt(tipoMedidorInput.value) || 6;
            const max = parseInt('9'.repeat(maxDigits), 10);
            if (valor > max) {
                this.value = max;
            }
        });
    }

    if (formAfericao) {
        formAfericao.addEventListener('submit', async (e) => {
            e.preventDefault();
            const kwhAtual = kwhAtualInput ? kwhAtualInput.value : '';
            const dataAfericao = document.getElementById('data_afericao')?.value;
            const maxDigits = tipoMedidorInput ? parseInt(tipoMedidorInput.value) || 6 : 6;
            const maxKwh = parseInt('9'.repeat(maxDigits), 10);

            if (kwhAtual.length > maxDigits) {
                showErrorModal(`O valor de kWh deve ter no máximo ${maxDigits} dígitos.`);
                if (ENABLE_DEBUG_LOGS) {
                    console.log(`Validação falhou: kwh_atual (${kwhAtual}) excede ${maxDigits} dígitos.`);
                }
                return;
            }

            const kwhAtualInt = parseInt(kwhAtual, 10) || 0;
            const ultimoKwhInt = parseInt(ultimoKwh, 10) || 0;
            const kwhError = document.getElementById('kwhError');

            // Validação considerando o "virar" do medidor
            if (ultimoKwh !== null) {
                let consumo;
                if (kwhAtualInt < ultimoKwhInt) {
                    // Medidor "virou"
                    consumo = (maxKwh - ultimoKwhInt) + kwhAtualInt;
                } else {
                    consumo = kwhAtualInt - ultimoKwhInt;
                }

                if (consumo < 0) {
                    if (kwhError) {
                        kwhError.textContent = `O valor de kWh (${kwhAtual}) resulta em um consumo negativo, o que não é permitido.`;
                        kwhError.classList.remove('hidden');
                    }
                    return;
                }
            }

            if (kwhError) {
                kwhError.classList.add('hidden'); // Limpar erro se a validação passar
            }

            const formData = new FormData(formAfericao);
            try {
                const response = await fetch('afericao.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    showSuccessModal(result.message);
                } else {
                    showErrorModal(result.message || 'Erro ao processar a aferição.');
                }
            } catch (error) {
                showErrorModal('Erro ao processar a aferição: ' + error.message);
                if (ENABLE_DEBUG_LOGS) {
                    console.error('Erro ao enviar formulário:', error);
                }
            }
        });
    }

    // Modal de Leitura
    const leituraModal = document.getElementById('leituraModal');
    if (leituraModal) {
        const openLeituraModal = document.getElementById('openLeituraModal');
        if (openLeituraModal) {
            openLeituraModal.addEventListener('click', () => {
                leituraModal.classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Leitura aberto.');
                }
            });
        }

        const closeLeituraModal = document.getElementById('closeLeituraModal');
        if (closeLeituraModal) {
            closeLeituraModal.addEventListener('click', () => {
                leituraModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Leitura fechado.');
                }
            });
        }

        const editLeitura = document.getElementById('editLeitura');
        if (editLeitura) {
            editLeitura.addEventListener('click', () => {
                leituraModal.classList.add('hidden');
                document.getElementById('editLeituraModal').classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Edição de Leitura aberto.');
                }
            });
        }

        const novaLeitura = document.getElementById('novaLeitura');
        if (novaLeitura) {
            novaLeitura.addEventListener('click', () => {
                leituraModal.classList.add('hidden');
                document.getElementById('novaLeituraModal').classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Nova Leitura aberto.');
                }
            });
        }
    }

    // Modal de Edição de Leitura
    const editLeituraModal = document.getElementById('editLeituraModal');
    if (editLeituraModal) {
        const closeEditLeituraModal = document.getElementById('closeEditLeituraModal');
        if (closeEditLeituraModal) {
            closeEditLeituraModal.addEventListener('click', () => {
                editLeituraModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Edição de Leitura fechado.');
                }
            });
        }
    }

    // Modal de Nova Leitura
    const novaLeituraModal = document.getElementById('novaLeituraModal');
    if (novaLeituraModal) {
        const closeNovaLeituraModal = document.getElementById('closeNovaLeituraModal');
        if (closeNovaLeituraModal) {
            closeNovaLeituraModal.addEventListener('click', () => {
                novaLeituraModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Nova Leitura fechado.');
                }
            });
        }
    }

    // Modal de Histórico
    const historicoModal = document.getElementById('historicoModal');
    if (historicoModal) {
        const openHistoricoModal = document.getElementById('openHistoricoModal');
        if (openHistoricoModal) {
            openHistoricoModal.addEventListener('click', () => {
                historicoModal.classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Histórico aberto.');
                }
            });
        }

        const closeHistoricoModal = document.getElementById('closeHistoricoModal');
        if (closeHistoricoModal) {
            closeHistoricoModal.addEventListener('click', () => {
                historicoModal.classList.add('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Histórico fechado.');
                }
            });
        }
    }

    // Modal de Aferição
    const afericaoModal = document.getElementById('afericaoModal');
    if (afericaoModal) {
        const openAfericaoModal = document.getElementById('openAfericaoModal');
        if (openAfericaoModal) {
            openAfericaoModal.addEventListener('click', () => {
                afericaoModal.classList.remove('hidden');
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Aferição aberto.');
                }
            });
        }

        const closeAfericaoModal = document.getElementById('closeAfericaoModal');
        if (closeAfericaoModal) {
            closeAfericaoModal.addEventListener('click', () => {
                afericaoModal.classList.add('hidden');
                if (formAfericao) {
                    formAfericao.reset();
                    const kwhError = document.getElementById('kwhError');
                    if (kwhError) {
                        kwhError.classList.add('hidden');
                    }
                }
                if (ENABLE_DEBUG_LOGS) {
                    console.log('Modal de Aferição fechado.');
                }
            });
        }
    }
});