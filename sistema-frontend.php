<?php
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle de Energia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: linear-gradient(145deg, #e0f2fe 0%, #f3f4f6 100%);
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">
    <header class="bg-white shadow-md p-4 sm:p-6">
        <div class="container mx-auto flex justify-center">
            <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-20">
        </div>
    </header>

    <div class="container mx-auto p-4 sm:p-6 flex-grow">
        <div class="flex flex-col sm:flex-row justify-between items-center mb-4 sm:mb-6">
            <div class="flex flex-wrap gap-2 mb-4 sm:mb-0">
                <?php if ($is_admin): ?>
                    <button id="openUsuariosModal" class="bg-indigo-500 text-white px-3 py-2 rounded text-sm sm:text-base hover:bg-indigo-600">Usuários</button>
                <?php else: ?>
                    <button id="openAlterarSenhaModal" class="bg-indigo-500 text-white px-3 py-2 rounded text-sm sm:text-base hover:bg-indigo-600">Senha</button>
                <?php endif; ?>
                <button id="openClassesModal" class="bg-blue-500 text-white px-3 py-2 rounded text-sm sm:text-base hover:bg-blue-600">Iluminação Pública</button>
                <button id="openLeituraModal" class="bg-blue-500 text-white px-3 py-2 rounded text-sm sm:text-base hover:bg-blue-600">Ciclos</button>
                <button id="openHistoricoModal" class="bg-purple-500 text-white px-3 py-2 rounded text-sm sm:text-base hover:bg-purple-600">Histórico</button>
                <button id="openAfericaoModal" class="bg-green-500 text-white px-3 py-2 rounded text-sm sm:text-base hover:bg-green-600">Aferir</button>
                <a href="logout.php" class="bg-red-500 text-white px-3 py-2 rounded text-sm sm:text-base hover:bg-red-600">Sair</a>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-center">Controle de Consumo de Energia</h1>
        </div>

        <?php if ($error_message): ?>
            <div class="bg-red-100 text-red-700 p-4 rounded mb-4 text-sm">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="bg-green-100 text-green-700 p-4 rounded mb-4 text-sm">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <!-- Modal de Usuários -->
        <div id="usuariosModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-semibold mb-4">Gerenciar Usuários</h2>
                <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                    <button type="button" id="openCadastrarUsuarioModal" class="bg-green-500 text-white px-3 py-2 rounded text-sm hover:bg-green-600">Cadastrar</button>
                    <button type="button" id="openEditarUsuariosModal" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Editar</button>
                    <button type="button" id="closeUsuariosModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Fechar</button>
                </div>
            </div>
        </div>
        <input type="hidden" id="tipo_medidor" value="<?php echo $tipo_medidor?>"/>

        <!-- Modal de Cadastro de Usuário -->
        <div id="cadastrarUsuarioModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-semibold mb-4">Cadastrar Novo Usuário</h2>
                <form id="cadastrarUsuarioForm" action="usuarios.php" method="POST" class="space-y-3 sm:space-y-4">
                    <input type="hidden" name="action" value="cadastrar">
                    <div>
                        <label class="block text-sm font-medium">Nome Completo</label>
                        <input type="text" name="name" id="name" class="w-full p-2 border rounded text-sm" required>
                        <p id="nameError" class="text-red-500 text-sm hidden">O nome completo é obrigatório.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">E-mail</label>
                        <input type="email" name="mail" id="mail" class="w-full p-2 border rounded text-sm" required>
                        <p id="mailError" class="text-red-500 text-sm hidden">Por favor, insira um e-mail válido.</p>
                    </div>
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeCadastrarUsuarioModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="submit" id="submitCadastrarUsuario" class="bg-green-500 text-white px-3 py-2 rounded text-sm hover:bg-green-600">Cadastrar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de Edição de Usuários -->
        <div id="editarUsuariosModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-2xl max-h-[80vh] flex flex-col">
                <div class="p-4 sm:p-6 bg-white border-b border-gray-200">
                    <h2 class="text-lg sm:text-xl font-semibold">Editar Usuários</h2>
                </div>
                <div class="flex-1 overflow-y-auto p-4 sm:p-6">
                    <div class="mb-4">
                        <label class="block text-sm font-medium">Buscar E-mail</label>
                        <input type="text" id="searchEmail" class="w-full p-2 border rounded text-sm" placeholder="Digite o e-mail...">
                    </div>
                    <div id="usuariosList">
                        <?php if (empty($usuarios)): ?>
                            <p class="text-gray-500 text-sm">Nenhum usuário cadastrado.</p>
                        <?php else: ?>
                            <?php foreach ($usuarios as $usuario): ?>
                                <div class="flex items-center justify-between p-2 border-b usuario-item" data-email="<?php echo htmlspecialchars($usuario['mail']); ?>">
                                    <span class="text-sm"><?php echo htmlspecialchars($usuario['name']); ?> (<?php echo htmlspecialchars($usuario['mail']); ?>)</span>
                                    <div class="flex space-x-2">
                                        <button type="button" class="editUsuarioBtn bg-blue-500 text-white p-1 rounded hover:bg-blue-600" data-id="<?php echo $usuario['id']; ?>" data-name="<?php echo htmlspecialchars($usuario['name']); ?>" data-mail="<?php echo htmlspecialchars($usuario['mail']); ?>">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15.828l-2.828.586.586-2.828L16.414 6.586z"></path>
                                            </svg>
                                        </button>
                                        <button type="button" class="deleteUsuarioBtn bg-red-500 text-white p-1 rounded hover:bg-red-600" data-id="<?php echo $usuario['id']; ?>">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5-4h4M7 7h10"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="p-4 sm:p-6 bg-white border-t border-gray-200">
                    <div class="flex justify-end">
                        <button type="button" id="closeEditarUsuariosModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Fechar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Edição Individual de Usuário -->
        <div id="editarUsuarioModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-semibold mb-4">Editar Usuário</h2>
                <form id="editarUsuarioForm" action="usuarios.php" method="POST" class="space-y-3 sm:space-y-4">
                    <input type="hidden" name="action" value="editar">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div>
                        <label class="block text-sm font-medium">Nome Completo</label>
                        <input type="text" name="name" id="edit_name" class="w-full p-2 border rounded text-sm" required>
                        <p id="editNameError" class="text-red-500 text-sm hidden">O nome completo é obrigatório.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">E-mail</label>
                        <input type="email" name="mail" id="edit_mail" class="w-full p-2 border rounded text-sm" required>
                        <p id="editMailError" class="text-red-500 text-sm hidden">Por favor, insira um e-mail válido.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Nova Senha (opcional)</label>
                        <input type="password" name="password" id="edit_password" class="w-full p-2 border rounded text-sm">
                        <p id="editPasswordError" class="text-red-500 text-sm hidden">A senha deve ter no mínimo 8 caracteres, com pelo menos uma letra maiúscula, uma minúscula, um número e um caractere especial.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Confirmar Nova Senha</label>
                        <input type="password" name="confirm_password" id="edit_confirm_password" class="w-full p-2 border rounded text-sm">
                        <p id="editConfirmPasswordError" class="text-red-500 text-sm hidden">As senhas não coincidem.</p>
                    </div>
                    <div>
                        <label class="block text-sm sm:text-base font-medium">Escolha o tipo do medidor</label>
                        <select
                            id="edit_medidor"
                            name="edit_medidor"
                            class="w-full p-2 border border-gray-300 rounded"
                            required>
                            <option value="" disabled <?php echo !isset($tipo_medidor) ? 'selected' : ''; ?>>Selecione uma opção</option>
                            <option value="4" <?php echo (isset($tipo_medidor) && $tipo_medidor == '4') ? 'selected' : ''; ?>>4 posições</option>
                            <option value="5" <?php echo (isset($tipo_medidor) && $tipo_medidor == '5') ? 'selected' : ''; ?>>5 posições</option>
                            <option value="6" <?php echo (isset($tipo_medidor) && $tipo_medidor == '6') ? 'selected' : ''; ?>>6 posições</option>
                        </select>
                        <p id="tipoMedidorError" class="text-red-500 text-sm hidden">Tipo do medidor é obrigatório.</p>
                    </div>
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeEditarUsuarioModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="submit" id="submitEditarUsuario" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Salvar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de Alteração de Senha -->
        <div id="alterarSenhaModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-semibold mb-4">Alterar Senha</h2>
                <form id="alterarSenhaForm" action="usuarios.php" method="POST" class="space-y-3 sm:space-y-4">
                    <input type="hidden" name="action" value="alterar_senha">
                    <div>
                        <label class="block text-sm font-medium">Senha Atual</label>
                        <input type="password" name="current_password" id="current_password" class="w-full p-2 border rounded text-sm" required>
                        <p id="currentPasswordError" class="text-red-500 text-sm hidden">A senha atual é obrigatória.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Nova Senha</label>
                        <input type="password" name="new_password" id="new_password" class="w-full p-2 border rounded text-sm" required>
                        <p id="newPasswordError" class="text-red-500 text-sm hidden">A nova senha deve ter no mínimo 8 caracteres, com pelo menos uma letra maiúscula, uma minúscula, um número e um caractere especial.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Confirmar Nova Senha</label>
                        <input type="password" name="confirm_new_password" id="confirm_new_password" class="w-full p-2 border rounded text-sm" required>
                        <p id="confirmNewPasswordError" class="text-red-500 text-sm hidden">As senhas não coincidem.</p>
                    </div>
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeAlterarSenhaModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="submit" id="submitAlterarSenha" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Salvar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de Iluminação Pública -->
        <div id="classesModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-2xl max-h-[80vh] flex flex-col">
                <div class="p-4 sm:p-6 flex-1 overflow-y-auto">
                    <h2 class="text-lg sm:text-xl font-semibold mb-4">Iluminação Pública</h2>
                    <div class="space-y-3 sm:space-y-4">
                        <?php if (empty($taxas)): ?>
                            <p class="text-red-500 text-sm">Nenhuma taxa de iluminação pública encontrada.</p>
                        <?php else: ?>
                            <?php foreach ($taxas as $index => $taxa): ?>
                                <div class="flex flex-col sm:flex-row items-center space-y-2 sm:space-y-0 sm:space-x-4">
                                    <label class="block text-sm font-medium w-full sm:w-1/2"><?php echo $labels[$index]; ?></label>
                                    <div class="flex items-center w-full sm:w-1/2">
                                        <span class="mr-2">R$</span>
                                        <input type="text" value="<?php echo number_format($taxa['preco'], 2, ',', '.'); ?>" class="w-full p-2 border rounded text-sm bg-gray-200" readonly>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="p-4 sm:p-6 bg-white border-t border-gray-200">
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeClassesModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="button" id="editClasses" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Editar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Edição de Iluminação Pública -->
        <div id="editClassesModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-2xl h-[80vh] flex flex-col">
                <!-- Cabeçalho fixo -->
                <div class="p-4 sm:p-6 bg-white border-b border-gray-200">
                    <h2 class="text-lg sm:text-xl font-semibold">Editar Iluminação Pública</h2>
                </div>
                <!-- Conteúdo rolável -->
                <div class="flex-1 overflow-y-auto p-4 sm:p-6">
                    <form id="editClassesModalForm" action="classe.php" method="POST" class="space-y-3 sm:space-y-4">
                        <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                        <div class="space-y-3 sm:space-y-4">
                            <?php if (empty($taxas)): ?>
                                <p class="text-red-500 text-sm">Nenhuma taxa de iluminação pública encontrada.</p>
                            <?php else: ?>
                                <?php foreach ($taxas as $index => $taxa): ?>
                                    <div class="flex flex-col sm:flex-row items-center space-y-2 sm:space-y-0 sm:space-x-4">
                                        <label class="block text-sm font-medium w-full sm:w-1/2"><?php echo $labels[$index]; ?></label>
                                        <div class="flex items-center w-full sm:w-1/2">
                                            <span class="mr-2">R$</span>
                                            <input 
                                                type="number" 
                                                step="0.01" 
                                                name="preco[<?php echo $index; ?>]" 
                                                value="<?php echo number_format($taxa['preco'], 2, '.', ''); ?>" 
                                                class="w-full p-2 border rounded text-sm" 
                                                required 
                                                min="0"
                                                oninvalid="this.setCustomValidity('Por favor, insira um preço válido maior ou igual a 0.')"
                                                oninput="this.setCustomValidity('')"
                                            >
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                <!-- Rodapé fixo com botões -->
                <div class="p-4 sm:p-6 bg-white border-t border-gray-200">
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeEditClassesModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="button" id="autoFillClassesButton" class="bg-green-500 text-white px-3 py-2 rounded text-sm hover:bg-green-600">Atualizar</button>
                        <button type="submit" form="editClassesModalForm" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Salvar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Ciclos -->
        <div id="leituraModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-semibold mb-4">Ciclos de Leituras</h2>
                <div class="space-y-3 sm:space-y-4">
                    <div>
                        <label class="block text-sm font-medium">Última Leitura</label>
                        <input type="date" value="<?php echo isset($leitura['leitura_atual']) ? $leitura['leitura_atual'] : ''; ?>" class="w-full p-2 border rounded text-sm bg-gray-200" readonly>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Próxima Leitura</label>
                        <input type="date" value="<?php echo isset($leitura['proxima_leitura']) ? $leitura['proxima_leitura'] : ''; ?>" class="w-full p-2 border rounded text-sm bg-gray-200" readonly>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">kWh do Última Leitura</label>
                        <input type="number" value="<?php echo isset($leitura['kwh_leitura']) ? $leitura['kwh_leitura'] : ''; ?>" class="w-full p-2 border rounded text-sm bg-gray-200" readonly>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Preço do kWh (R$)</label>
                        <input type="number" step="0.00001" value="<?php echo isset($leitura['preco_kwh']) ? number_format($leitura['preco_kwh'], 5, '.', '') : ''; ?>" class="w-full p-2 border rounded text-sm bg-gray-200" readonly>
                    </div>
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeLeituraModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="button" id="editLeitura" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Editar</button>
                        <button type="button" id="novaLeitura" class="bg-yellow-500 text-white px-3 py-2 rounded text-sm hover:bg-yellow-600">Novo</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Edição de Leitura -->
        <div id="editLeituraModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-semibold mb-4">Editar Leitura</h2>
                <form id="editLeituraForm" action="ciclo.php" method="POST" class="space-y-3 sm:space-y-4">
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                    <input type="hidden" name="leitura_id" value="<?php echo isset($leitura['id']) ? $leitura['id'] : ''; ?>">
                    <div>
                        <label class="block text-sm font-medium">Última Leitura</label>
                        <input type="date" name="leitura_atual" id="edit_leitura_atual" value="<?php echo isset($leitura['leitura_atual']) ? $leitura['leitura_atual'] : ''; ?>" class="w-full p-2 border rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Próxima Leitura</label>
                        <input type="date" name="proxima_leitura" id="edit_proxima_leitura" value="<?php echo isset($leitura['proxima_leitura']) ? $leitura['proxima_leitura'] : ''; ?>" class="w-full p-2 border rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">kWh do Última Leitura</label>
                        <input type="number" name="kwh_leitura" id="edit_kwh_leitura" value="<?php echo isset($leitura['kwh_leitura']) ? $leitura['kwh_leitura'] : ''; ?>" class="w-full p-2 border rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Preço do kWh (R$)</label>
                        <input type="number" step="0.00001" name="preco_kwh" id="edit_preco_kwh" value="<?php echo isset($leitura['preco_kwh']) ? number_format($leitura['preco_kwh'], 5, '.', '') : ''; ?>" class="w-full p-2 border rounded text-sm">
                    </div>
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeEditLeituraModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="submit" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Salvar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de Nova Leitura -->
        <div id="novaLeituraModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-semibold mb-4">Novo Ciclo de Leitura</h2>
                <form id="novaLeituraForm" action="ciclo.php" method="POST" class="space-y-3 sm:space-y-4">
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                    <div>
                        <label class="block text-sm font-medium">Última Leitura</label>
                        <input type="date" name="leitura_atual" id="novo_leitura_atual" value="<?php echo isset($leitura['proxima_leitura']) ? $leitura['proxima_leitura'] : ''; ?>" class="w-full p-2 border rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Próxima Leitura</label>
                        <input type="date" name="proxima_leitura" id="novo_proxima_leitura" class="w-full p-2 border rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">kWh do Última Leitura</label>
                        <input type="number" name="kwh_leitura" id="novo_kwh_leitura" value="<?php echo $ultimo_kwh !== null ? $ultimo_kwh : ''; ?>" class="w-full p-2 border rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Preço do kWh (R$)</label>
                        <input type="number" step="0.00001" name="preco_kwh" id="novo_preco_kwh" class="w-full p-2 border rounded text-sm">
                    </div>
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeNovaLeituraModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="submit" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Salvar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de Histórico -->
        <div id="historicoModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md sm:max-w-4xl max-h-[80vh] flex flex-col">
                <div class="p-4 sm:p-6 bg-white border-b border-gray-200">
                    <h2 class="text-lg sm:text-xl font-semibold">Histórico de Aferições</h2>
                </div>
                <div class="flex-1 overflow-y-auto p-4 sm:p-6">
                    <?php if (empty($afericoes)): ?>
                        <p class="text-gray-500 text-sm">Nenhuma aferição cadastrada para a leitura atual.</p>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse">
                                <thead>
                                    <tr class="bg-gray-200">
                                        <th class="p-2 border text-sm">Data</th>
                                        <th class="p-2 border text-sm">kWh Atual</th>
                                        <th class="p-2 border text-sm">kWh Consumido</th>
                                        <th class="p-2 border text-sm">kWh/Dia</th>
                                        <th class="p-2 border text-sm">Total (R$)</th>
                                        <th class="p-2 border text-sm">Iluminação Pública</th>
                                        <th class="p-2 border text-sm">Ação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                  
                                    <?php foreach ($afericoes as $afericao): ?>
                                        <tr>
                                            
                                            <?php $calc = calcularKwh($afericao['kwh_atual'], isset($leitura['kwh_leitura']) ? $leitura['kwh_leitura'] : 0, $tipo_medidor);?>
                                            <td class="p-2 border text-sm"><?php echo date('d/m/Y', strtotime($afericao['data_afericao'])); ?></td>
                                            <td class="p-2 border text-sm"><?php echo $afericao['kwh_atual']; ?></td>
                                            <td class="p-2 border text-sm"><?php echo $calc; ?></td>
                                            <td class="p-2 border text-sm"><?php echo $afericao['kwh_dia'] ?? 0; ?></td>
                                            <td class="p-2 border text-sm"><?php echo 'R$ ' . number_format($afericao['total_reais'] ?? 0, 2, ',', '.'); ?></td>
                                            <td class="p-2 border text-sm"><?php echo htmlspecialchars($afericao['faixa_consumo'] ?? 'Não definida'); ?></td>
                                            <td class="p-2 border text-sm">
                                               <button type="button" class="deleteAfericaoBtn bg-red-500 text-white p-1 rounded hover:bg-red-600" data-id="<?php echo $afericao['id']; ?>">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5-4h4M7 7h10"></path>
                                                </svg>
                                               </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="p-4 sm:p-6 bg-white border-t border-gray-200">
                    <div class="flex justify-end">
                        <button type="button" id="closeHistoricoModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Fechar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Aferição -->
        <div id="afericaoModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-semibold mb-4">Adicionar Aferição</h2>
                <form action="afericao.php" method="POST" class="space-y-3 sm:space-y-4" id="formAfericao">
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                    <input type="hidden" name="leitura_id" value="<?php echo isset($leitura['id']) ? $leitura['id'] : ''; ?>">
                    <div>
                        <label class="block text-sm font-medium">Data da Aferição</label>
                        <input type="date" name="data_afericao" id="data_afericao" value="<?php echo $data_atual; ?>" min="<?php echo isset($leitura['leitura_atual']) ? $leitura['leitura_atual'] : ''; ?>" max="<?php echo isset($leitura['proxima_leitura']) ? $leitura['proxima_leitura'] : ''; ?>" class="w-full p-2 border rounded text-sm" required>
                        <p id="dataError" class="text-red-200 text-sm hidden">A data atual do servidor está fora do intervalo permitido (<?php echo isset($leitura['leitura_atual']) ? date('d/m/Y', strtotime($leitura['leitura_atual'])) : 'N/A'; ?> a <?php echo isset($leitura['proxima_leitura']) ? date('d/m/Y', strtotime($leitura['proxima_leitura'])) : 'N/A'; ?>).</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">kWh Atual</label>
                        <input type="number" name="kwh_atual" id="kwh_atual" class="w-full p-2 border rounded text-sm" required min="0">
                        <p id="kwhError" class="text-red-500 text-sm hidden">O valor de kWh deve ser maior que o último registro (<?php echo $ultimo_kwh !== null ? $ultimo_kwh : 'N/A'; ?>).</p>
                    </div>
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                        <button type="button" id="closeAfericaoModal" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                        <button type="submit" id="submitAfericao" class="bg-green-500 text-white px-3 py-2 rounded text-sm hover:bg-green-600">Adicionar Aferição</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de Erro -->
        <div id="errorModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden" style="z-index: 1000;">
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-lg max-w-md w-full transform transition-transform">
                <div class="flex items-center mb-4">
                    <svg class="w-6 h-6 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01"></path>
                    </svg>
                    <h2 class="text-lg sm:text-xl font-semibold text-red-700">Erro</h2>
                </div>
                <p id="errorMessage" class="text-sm sm:text-base text-gray-700"></p>
                <div class="mt-4 sm:mt-6 flex justify-end">
                    <button id="closeErrorModal" class="bg-red-500 text-white px-3 py-2 rounded text-sm hover:bg-red-600">OK</button>
                </div>
            </div>
        </div>

        <!-- Modal de Sucesso -->
        <div id="successModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden" style="z-index: 1000;">
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-lg max-w-md w-full transform transition-transform">
                <div class="flex items-center mb-4">
                    <svg class="w-6 h-6 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <h2 class="text-lg sm:text-xl font-semibold text-green-700">Sucesso</h2>
                </div>
                <p id="successMessage" class="text-sm sm:text-base text-gray-700"></p>
                <div class="mt-4 sm:mt-6 flex justify-end">
                    <button id="closeSuccessModal" class="bg-green-500 text-white px-3 py-2 rounded text-sm hover:bg-green-600">OK</button>
                </div>
            </div>
        </div>

        <?php if (!empty($leitura)): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-4 sm:mb-6">
            <div class="bg-green-500 text-white rounded-lg border-4 border-green-700 p-4 sm:p-6 transform hover:scale-105 transition-transform duration-200 lg:col-span-2">
                <div class="flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <h3 class="text-sm sm:text-base font-semibold">Valor da Conta (R$)</h3>
                        <p class="text-xl sm:text-2xl font-bold">
                            <?php echo $valor_conta; ?>
                        </p>
                    </div>
                </div>
            </div>

        <div class="bg-red-500 text-white rounded-lg border-4 border-red-700 p-4 sm:p-6 transform hover:scale-105 transition-transform duration-200 lg:col-span-2">
            <div class="flex items-center">
                <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
                <div>
                    <h3 class="text-sm sm:text-base font-semibold">kWh (Total)</h3>
                    <p class="text-xl sm:text-2xl font-bold">
                        <?php echo (int)$kwh_total; ?>
                    </p>
                </div>
            </div>
        </div>

            <div class="bg-purple-500 text-white rounded-lg shadow-lg p-4 sm:p-6 transform hover:scale-105 transition-transform duration-200">
                <div class="flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <h3 class="text-sm sm:text-base font-semibold">Preço do kWh (R$)</h3>
                        <p class="text-lg sm:text-xl font-bold">
                            R$ <?php echo number_format($leitura['preco_kwh'], 5, ',', '.'); ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-pink-500 text-white rounded-lg shadow-lg p-4 sm:p-6 transform hover:scale-105 transition-transform duration-200">
                <div class="flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    <div>
                        <h3 class="text-sm sm:text-base font-semibold">Taxa de Iluminação (R$)</h3>
                        <p class="text-lg sm:text-xl font-bold">
                            <?php echo $taxa_iluminacao; ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-blue-500 text-white rounded-lg shadow-lg p-4 sm:p-6 transform hover:scale-105 transition-transform duration-200">
                <div class="flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    <div>
                        <h3 class="text-sm sm:text-base font-semibold">kWh Consumido (Última Aferição)</h3>
                        <p class="text-lg sm:text-xl font-bold">
                            <?php echo number_format((float)$kwh_consumido_ultima_afericao, 0); ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-yellow-500 text-white rounded-lg shadow-lg p-4 sm:p-6 transform hover:scale-105 transition-transform duration-200">
                <div class="flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    <div>
                        <h3 class="text-sm sm:text-base font-semibold">Média Diária do Cliclo (kWh)</h3>
                        <p class="text-lg sm:text-xl font-bold">
                            <?php echo $media_consumo_diario; ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-orange-500 text-white rounded-lg shadow-lg p-4 sm:p-6 transform hover:scale-105 transition-transform duration-200">
                <div class="flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <div>
                        <h3 class="text-sm sm:text-base font-semibold">Última Aferição</h3>
                        <p class="text-lg sm:text-xl font-bold">
                            <?php echo $ultima_afericao_data; ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-teal-500 text-white rounded-lg shadow-lg p-4 sm:p-6 transform hover:scale-105 transition-transform duration-200">
                <div class="flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <div>
                        <h3 class="text-sm sm:text-base font-semibold">Próxima Marcação</h3>
                        <p class="text-lg sm:text-xl font-bold">
                            <?php echo date('d/m/Y', strtotime($leitura['proxima_leitura'])); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <script src="js/sistema.js" onerror="console.error('Falha ao carregar js/sistema.js. Verifique o caminho, permissões ou tipo MIME.');" onload="console.log('js/sistema.js carregado com sucesso.');"></script>
    <script>
        const ultimoKwh = <?php echo json_encode($ultimo_kwh); ?>;
        <?php if ($ENABLE_DEBUG_LOGS): ?>
            console.log('Último kWh registrado:', ultimoKwh);
        <?php endif; ?>

        const ultimaLeitura = <?php echo json_encode($leitura); ?>;
        <?php if ($ENABLE_DEBUG_LOGS): ?>
            console.log('Última leitura:', ultimaLeitura);
        <?php endif; ?>

        const loggedUserId = <?php echo json_encode($user_id); ?>;
        <?php if ($ENABLE_DEBUG_LOGS): ?>
            console.log('ID do usuário logado:', loggedUserId);
        <?php endif; ?>

        document.addEventListener('DOMContentLoaded', () => {
            <?php if ($ENABLE_DEBUG_LOGS): ?>
                console.log('DOM completamente carregado.');
                console.log('Estado de showErrorModal:', typeof showErrorModal);
            <?php endif; ?>

            if (typeof showErrorModal === 'undefined') {
                <?php if ($ENABLE_DEBUG_LOGS): ?>
                    console.warn('showErrorModal não definido. Usando fallback.');
                <?php endif; ?>
                window.showErrorModal = function(message) {
                    alert('Erro (Fallback): ' + message);
                };
            }

            <?php if ($error_message): ?>
                <?php if ($ENABLE_DEBUG_LOGS): ?>
                    console.log('Chamando showErrorModal com:', <?php echo json_encode($error_message); ?>);
                <?php endif; ?>
                showErrorModal(<?php echo json_encode($error_message); ?>);
            <?php endif; ?>

            // Eventos para o modal de Usuários
            <?php if ($is_admin): ?>
                document.getElementById('openUsuariosModal').addEventListener('click', () => {
                    document.getElementById('usuariosModal').classList.remove('hidden');
                    <?php if ($ENABLE_DEBUG_LOGS): ?>
                        console.log('Modal de Usuários aberto.');
                    <?php endif; ?>
                });

                document.getElementById('closeUsuariosModal').addEventListener('click', () => {
                    document.getElementById('usuariosModal').classList.add('hidden');
                    <?php if ($ENABLE_DEBUG_LOGS): ?>
                        console.log('Modal de Usuários fechado.');
                    <?php endif; ?>
                });

                document.getElementById('openCadastrarUsuarioModal').addEventListener('click', () => {
                    document.getElementById('usuariosModal').classList.add('hidden');
                    document.getElementById('cadastrarUsuarioModal').classList.remove('hidden');
                    <?php if ($ENABLE_DEBUG_LOGS): ?>
                        console.log('Modal de Cadastro de Usuário aberto.');
                    <?php endif; ?>
                });

                document.getElementById('closeCadastrarUsuarioModal').addEventListener('click', () => {
                    document.getElementById('cadastrarUsuarioModal').classList.add('hidden');
                    <?php if ($ENABLE_DEBUG_LOGS): ?>
                        console.log('Modal de Cadastro de Usuário fechado.');
                    <?php endif; ?>
                });

                document.getElementById('openEditarUsuariosModal').addEventListener('click', () => {
                    document.getElementById('usuariosModal').classList.add('hidden');
                    document.getElementById('editarUsuariosModal').classList.remove('hidden');
                    <?php if ($ENABLE_DEBUG_LOGS): ?>
                        console.log('Modal de Edição de Usuários aberto.');
                    <?php endif; ?>
                });

                document.getElementById('closeEditarUsuariosModal').addEventListener('click', () => {
                    document.getElementById('editarUsuariosModal').classList.add('hidden');
                    <?php if ($ENABLE_DEBUG_LOGS): ?>
                        console.log('Modal de Edição de Usuários fechado.');
                    <?php endif; ?>
                });
            <?php else: ?>
                document.getElementById('openAlterarSenhaModal').addEventListener('click', () => {
                    document.getElementById('alterarSenhaModal').classList.remove('hidden');
                    <?php if ($ENABLE_DEBUG_LOGS): ?>
                        console.log('Modal de Alteração de Senha aberto.');
                    <?php endif; ?>
                });

                document.getElementById('closeAlterarSenhaModal').addEventListener('click', () => {
                    document.getElementById('alterarSenhaModal').classList.add('hidden');
                    <?php if ($ENABLE_DEBUG_LOGS): ?>
                        console.log('Modal de Alteração de Senha fechado.');
                    <?php endif; ?>
                });
            <?php endif; ?>

            document.getElementById('openClassesModal').addEventListener('click', () => {
                document.getElementById('classesModal').classList.remove('hidden');
            });

            document.getElementById('closeClassesModal').addEventListener('click', () => {
                document.getElementById('classesModal').classList.add('hidden');
            });

            document.getElementById('editClasses').addEventListener('click', () => {
                document.getElementById('classesModal').classList.add('hidden');
                document.getElementById('editClassesModal').classList.remove('hidden');
            });

            document.getElementById('closeEditClassesModal').addEventListener('click', () => {
                document.getElementById('editClassesModal').classList.add('hidden');
            });
        });
    </script>
</body>
</html>