<?php
class UserManagementPlugin {
    private $pluginDir;
    
    public function __construct() {
        $this->pluginDir = basename(dirname(__FILE__));
        add_filter('admin_menu_items', [$this, 'addAdminMenu']);
    }
    
    public function addAdminMenu($menuItems) {
        $menuItems[] = [
            'title' => 'مدیریت کاربران',
            'url' => BASE_URL . '/plugins/' . $this->pluginDir . '/admin/users.php',
            'icon' => 'fas fa-users'
        ];
        
        $menuItems[] = [
            'title' => 'تنظیمات کاربران',
            'url' => BASE_URL . '/plugins/' . $this->pluginDir . '/admin/settings.php',
            'icon' => 'fas fa-user-cog'
        ];
        
        return $menuItems;
    }
}

new UserManagementPlugin();