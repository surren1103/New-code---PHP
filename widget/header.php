<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

$bs_c_logo_url_path='img/global_images/'.ADMIN_IMAGE;
$c_name=explode(' ',ADMIN_TITLE);

$c_name_details='';
/*if(file_exists($bs_c_logo_url_path) && ADMIN_IMAGE)
{
$c_name_details="<img src='$bs_c_logo_url_path' height='40' />";
} */
$count=0;
foreach($c_name as $key =>$value)
{
if($count%2==1)
$c_name_details.='<span>'.$value.'</span> ';
else
$c_name_details.=$value.' ';
$count++;
}
?>
<header class="header black-bg erp-header">
    <div class="erp-header-left">
        <button type="button" id="erpSidebarToggle" class="erp-sidebar-toggle" aria-label="Toggle navigation">
            <i class="icon-reorder"></i>
        </button>
        <a href="dashboard.php" class="logo erp-logo"><?PHP echo $c_name_details ?></a>
    </div>

    <div class="erp-header-center edit_hidden">
        <div class="erp-global-search">
            <i class="icon-search"></i>
            <input class="search" id="innersearch" type="text" placeholder="Search this page..."
                onkeyup="searchPrompt(event, this.value, true, 'blue', 'yellow', 'innersearch', 'main-content')">
            <i id="innersearch_next" class="icon-arrow-right erp-search-next" style="display:none;" onclick="inner_search_goto()"></i>
            <input id="innersearch_index" type="hidden" value="0">
        </div>
    </div>

    <div class="top-nav erp-header-actions">
        <ul class="nav pull-right top-menu">
            <li class="hidden-phone erp-last-login">
                <span>
                <?PHP
                $last_login_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM log_tb WHERE del=1 AND log_username='$a_username' AND log_page='index' AND log_operation='login' AND log_status='Successful' order by log_timestamp DESC LIMIT 1,1"));
                $log_timestamp=$last_login_sql[0] ?? '';
                if($log_timestamp) echo 'Last login '.date('d M y, h:i a',strtotime($log_timestamp));
                ?>
                </span>
            </li>
            <li class="hidden-phone">
                <a href="<?PHP echo $_SERVER['PHP_SELF']; ?>" class="erp-icon-btn" title="Refresh"><i class="icon-refresh"></i></a>
            </li>

            <!-- Appearance / Color Theme Switcher -->
            <li class="dropdown erp-theme-menu">
                <a href="#" class="dropdown-toggle erp-icon-btn erp-theme-toggle"
                   data-toggle="dropdown" title="Appearance & Theme" aria-label="Appearance and theme">
                    <i class="icon-adjust"></i>
                </a>
                <div class="dropdown-menu erp-theme-dropdown">
                    <div class="erp-theme-title">Appearance</div>
                    <div class="erp-appearance-options">
                        <button type="button" data-appearance="light"><i class="icon-sun"></i><span>Light</span></button>
                        <button type="button" data-appearance="dark"><i class="icon-moon"></i><span>Dark</span></button>
                        <button type="button" data-appearance="auto"><i class="icon-desktop"></i><span>Auto</span></button>
                    </div>
                    <div class="erp-theme-divider"></div>
                    <div class="erp-theme-title">Color Theme</div>
                    <button type="button" class="erp-color-option" data-color-theme="ocean"><span class="erp-theme-dot ocean"></span><span>Ocean Blue + Coral</span><i class="icon-ok erp-theme-check"></i></button>
                    <button type="button" class="erp-color-option" data-color-theme="midnight"><span class="erp-theme-dot midnight"></span><span>Midnight + Coral</span><i class="icon-ok erp-theme-check"></i></button>
                    <button type="button" class="erp-color-option" data-color-theme="teal"><span class="erp-theme-dot teal"></span><span>Teal Professional</span><i class="icon-ok erp-theme-check"></i></button>
                    <button type="button" class="erp-color-option" data-color-theme="indigo"><span class="erp-theme-dot indigo"></span><span>Indigo Modern</span><i class="icon-ok erp-theme-check"></i></button>
                </div>
            </li>

            <li class="dropdown erp-user-menu">
                <a data-toggle="dropdown" class="dropdown-toggle erp-user-trigger" href="#">
                    <img src="<?PHP echo 'thumb.php?src='.$bs_member_photo.'&size=32x32';?>" height="32" width="32" alt="User">
                    <span class="username dont-show"><?PHP echo $bs_client_name ?></span>
                    <b class="caret"></b>
                </a>
                <ul class="dropdown-menu extended logout erp-user-dropdown">
                    <li><a href="dashboard.php"><i class="icon-dashboard"></i> Dashboard</a></li>
                    <li class="edit_hidden"><a href="task_add.php"><i class="icon-calculator"></i> Time Sheet</a></li>
                    <li><a href="logout"><i class="icon-key"></i> Log Out</a></li>
                </ul>
            </li>
        </ul>
    </div>
</header>
<script>
(function () {
    'use strict';

    var appearanceKey = 'erpAppearance';
    var colorKey = 'erpColorTheme';

    function storedAppearance() {
        return localStorage.getItem(appearanceKey) || 'light';
    }

    function storedColor() {
        return localStorage.getItem(colorKey) || 'ocean';
    }

    function resolveAppearance(mode) {
        if (mode === 'auto') {
            return (window.matchMedia &&
                    window.matchMedia('(prefers-color-scheme: dark)').matches)
                    ? 'dark' : 'light';
        }
        return mode === 'dark' ? 'dark' : 'light';
    }

    function updateControls(appearance, color) {
        var buttons = document.querySelectorAll('.erp-appearance-options button');
        Array.prototype.forEach.call(buttons, function (button) {
            var active = button.getAttribute('data-appearance') === appearance;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        buttons = document.querySelectorAll('.erp-color-option');
        Array.prototype.forEach.call(buttons, function (button) {
            var active = button.getAttribute('data-color-theme') === color;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function applyTheme() {
        var appearance = storedAppearance();
        var color = storedColor();

        document.documentElement.setAttribute(
            'data-theme',
            resolveAppearance(appearance)
        );
        document.documentElement.setAttribute('data-appearance', appearance);
        document.documentElement.setAttribute('data-color-theme', color);

        updateControls(appearance, color);
    }

    function toggleSidebar() {
        if (window.innerWidth < 768) {
            document.body.classList.toggle('erp-sidebar-open');
        } else {
            document.body.classList.toggle('erp-sidebar-collapsed');
        }
    }

    /* Apply stored theme immediately. No changes are needed to <html> on individual pages. */
    applyTheme();

    document.addEventListener('DOMContentLoaded', function () {
        var sidebarButton = document.getElementById('erpSidebarToggle');
        if (sidebarButton) {
            sidebarButton.addEventListener('click', function (event) {
                event.preventDefault();
                toggleSidebar();
            });
        }

        var buttons = document.querySelectorAll('.erp-appearance-options button');
        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                localStorage.setItem(
                    appearanceKey,
                    this.getAttribute('data-appearance') || 'light'
                );
                applyTheme();
            });
        });

        buttons = document.querySelectorAll('.erp-color-option');
        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                localStorage.setItem(
                    colorKey,
                    this.getAttribute('data-color-theme') || 'ocean'
                );
                applyTheme();
            });
        });

        var themeDropdown = document.querySelector('.erp-theme-dropdown');
        if (themeDropdown) {
            themeDropdown.addEventListener('click', function (event) {
                event.stopPropagation();
            });
        }

        document.addEventListener('click', function (event) {
            if (window.innerWidth < 768 &&
                document.body.classList.contains('erp-sidebar-open')) {
                var sidebar = document.getElementById('sidebar');
                var toggle = document.getElementById('erpSidebarToggle');

                if (sidebar && !sidebar.contains(event.target) &&
                    toggle && !toggle.contains(event.target)) {
                    document.body.classList.remove('erp-sidebar-open');
                }
            }
        });
    });

    if (window.matchMedia) {
        var mq = window.matchMedia('(prefers-color-scheme: dark)');
        var systemChanged = function () {
            if (storedAppearance() === 'auto') {
                applyTheme();
            }
        };

        if (mq.addEventListener) mq.addEventListener('change', systemChanged);
        else if (mq.addListener) mq.addListener(systemChanged);
    }

    window.ERPTheme = {
        apply: applyTheme,
        reset: function () {
            localStorage.removeItem(appearanceKey);
            localStorage.removeItem(colorKey);
            applyTheme();
        }
    };
})();
</script>