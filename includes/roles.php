<?php
class RoleStyles {
    public static function getAvatarStyle($rolesString) {
        if (empty($rolesString)) {
            return 'border-color: var(--color-primary); box-shadow: 0 0 10px rgba(0,255,204,0.2);';
        }

        $roles = explode(',', $rolesString);
        
        if (in_array('Somnia Team', $roles)) {
            return 'border-color: #ffb703; box-shadow: 0 0 15px rgba(255,183,3,0.5);';
        }
        if (in_array('Somnia Guardian', $roles)) {
            return 'border-color: #00f5ff; box-shadow: 0 0 15px rgba(0,245,255,0.5);';
        }
        if (in_array('Builder', $roles)) {
            return 'border-color: #00ffcc; box-shadow: 0 0 15px rgba(0,255,204,0.5);';
        }
        if (in_array('Art Core', $roles)) {
            return 'border-color: #ff00ff; box-shadow: 0 0 15px rgba(255,0,255,0.5);';
        }
        if (in_array('OG Somniac', $roles)) {
            return 'border-color: #b026ff; box-shadow: 0 0 15px rgba(176,38,255,0.5);';
        }
        
        return 'border-color: var(--color-primary); box-shadow: 0 0 10px rgba(0,255,204,0.2);';
    }
    
    public static function getRoleBadge($rolesString) {
        if (empty($rolesString)) return '';
        $roles = explode(',', $rolesString);
        
        // Return just the top role for the badge
        if (in_array('Somnia Team', $roles)) return '<span class="role-badge" style="background:rgba(255,183,3,0.1); color:#ffb703; border:1px solid #ffb703; font-size:0.7rem; padding:2px 6px; border-radius:10px; margin-left:5px; white-space:nowrap;">Somnia Team</span>';
        if (in_array('Somnia Guardian', $roles)) return '<span class="role-badge" style="background:rgba(0,245,255,0.1); color:#00f5ff; border:1px solid #00f5ff; font-size:0.7rem; padding:2px 6px; border-radius:10px; margin-left:5px; white-space:nowrap;">Guardian</span>';
        if (in_array('Builder', $roles)) return '<span class="role-badge" style="background:rgba(0,255,204,0.1); color:#00ffcc; border:1px solid #00ffcc; font-size:0.7rem; padding:2px 6px; border-radius:10px; margin-left:5px; white-space:nowrap;">Builder</span>';
        if (in_array('Art Core', $roles)) return '<span class="role-badge" style="background:rgba(255,0,255,0.1); color:#ff00ff; border:1px solid #ff00ff; font-size:0.7rem; padding:2px 6px; border-radius:10px; margin-left:5px; white-space:nowrap;">Art Core</span>';
        if (in_array('OG Somniac', $roles)) return '<span class="role-badge" style="background:rgba(176,38,255,0.1); color:#b026ff; border:1px solid #b026ff; font-size:0.7rem; padding:2px 6px; border-radius:10px; margin-left:5px; white-space:nowrap;">OG Somniac</span>';
        
        return '';
    }
    public static function getStyles() {
        return '
        <style>
            /* Base Role Avatar */
            .role-avatar {
                position: relative;
                z-index: 1;
            }
            .role-avatar::after {
                content: "";
                position: absolute;
                top: -4px; left: -4px; right: -4px; bottom: -4px;
                border-radius: 50%;
                z-index: 2;
                pointer-events: none;
            }
            .role-avatar img, .role-avatar .feed-avatar-inner {
                border-radius: 50%;
                width: 100%;
                height: 100%;
                object-fit: cover;
                position: relative;
                z-index: 3;
            }

            /* Somnia Team - Glowing Gold Crown/Ring */
            .role-border-team::after {
                border: 2px solid #ffb703;
                box-shadow: 0 0 10px #ffb703, inset 0 0 10px #ffb703;
                animation: pulse-gold 2s infinite;
            }
            @keyframes pulse-gold { 0% { box-shadow: 0 0 5px #ffb703; } 50% { box-shadow: 0 0 15px #ffb703, inset 0 0 5px #ffb703; } 100% { box-shadow: 0 0 5px #ffb703; } }

            /* Somnia Guardian - Tech Hex Shield */
            .role-border-guardian::after {
                border: 2px dashed #00f5ff;
                animation: spin-slow 10s linear infinite;
            }
            .role-border-guardian {
                box-shadow: 0 0 15px rgba(0,245,255,0.4);
            }
            @keyframes spin-slow { 100% { transform: rotate(360deg); } }

            /* Builder - Cyberpunk construction dashes */
            .role-border-builder::after {
                border: 3px double #00ffcc;
                border-top-color: transparent;
                border-bottom-color: transparent;
                animation: spin-fast 4s linear infinite;
            }
            .role-border-builder {
                box-shadow: 0 0 10px rgba(0,255,204,0.3);
            }
            @keyframes spin-fast { 100% { transform: rotate(360deg); } }

            /* Art Core - Gradient Brush */
            .role-border-artcore::after {
                background: linear-gradient(45deg, #ff00ff, #00f5ff, #ffb703, #ff00ff);
                background-size: 200% 200%;
                animation: gradient-shift 3s ease infinite;
                z-index: 0; /* Behind the image */
            }
            .role-border-artcore img { margin: 2px; width: calc(100% - 4px); height: calc(100% - 4px); }
            @keyframes gradient-shift { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }

            /* OG Somniac - Cosmic Purple Aura */
            .role-border-og::after {
                border: 2px solid #b026ff;
                box-shadow: 0 0 20px #b026ff;
                animation: pulse-purple 3s infinite;
            }
            @keyframes pulse-purple { 0% { box-shadow: 0 0 10px #b026ff; transform: scale(1); } 50% { box-shadow: 0 0 25px #b026ff; transform: scale(1.05); } 100% { box-shadow: 0 0 10px #b026ff; transform: scale(1); } }
        </style>';
    }

    public static function getAvatarClass($rolesString) {
        if (empty($rolesString)) return 'role-avatar';
        $roles = explode(',', $rolesString);
        
        if (in_array('Somnia Team', $roles)) return 'role-avatar role-border-team';
        if (in_array('Somnia Guardian', $roles)) return 'role-avatar role-border-guardian';
        if (in_array('Builder', $roles)) return 'role-avatar role-border-builder';
        if (in_array('Art Core', $roles)) return 'role-avatar role-border-artcore';
        if (in_array('OG Somniac', $roles)) return 'role-avatar role-border-og';
        
        return 'role-avatar';
    }
}
?>
