<?php
declare(strict_types=1);
require __DIR__ . '/../backend/operational-workspaces.php';

foreach (['tcrm' => '/tcrm/', 'smm' => '/smm/'] as $name => $path) {
    if (fvpWorkspacePath($name) !== $path) throw new RuntimeException('Workspace route mismatch');
}
foreach ([null, ['smm'], '//example.invalid', '/backend/', 'tcrm/../smm'] as $destination) {
    if (fvpWorkspacePath($destination) !== null) throw new RuntimeException('Unexpected login destination');
}
foreach (['technical_admin', 'marketing', 'salesperson', 'editor'] as $role) {
    if (fvpWorkspaceAllowed(['role_id' => $role])) throw new RuntimeException('Role gained access prematurely');
}
if (!fvpWorkspaceAllowed(['role_id' => 'operational_admin'])) throw new RuntimeException('AO access missing');
echo "Workspace routes and role boundaries OK.\n";
