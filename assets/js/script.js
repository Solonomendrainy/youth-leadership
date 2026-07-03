
// ======================================================
// YOUTH LEADERSHIP ON INNOVATION - JavaScript
// ======================================================

// Initialisation des tooltips Bootstrap
document.addEventListener('DOMContentLoaded', function() {
    // Activer tous les tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Activer tous les popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-dismiss des alertes après 5 secondes
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
        alerts.forEach(function(alert) {
            var closeBtn = alert.querySelector('.btn-close');
            if (closeBtn) {
                closeBtn.click();
            }
        });
    }, 5000);

    // Toggle sidebar sur mobile
    var sidebarToggle = document.querySelector('.sidebar-toggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('.sidebar').classList.toggle('show');
        });
    }
});

// ======================================================
// Fonctions utilitaires
// ======================================================

// Formater une date
function formatDate(dateString) {
    if (!dateString) return '-';
    var date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

// Formater un nombre avec séparateur de milliers
function formatNumber(number) {
    return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

// Générer un numéro de certificat
function generateCertificateNumber() {
    var date = new Date();
    var year = date.getFullYear();
    var month = String(date.getMonth() + 1).padStart(2, '0');
    var day = String(date.getDate()).padStart(2, '0');
    var random = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
    return 'CERT-' + year + month + day + '-' + random;
}

// Valider un email
function validateEmail(email) {
    var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Valider un numéro de téléphone
function validatePhone(phone) {
    var re = /^[0-9+\-\s()]+$/;
    return re.test(phone);
}

// ======================================================
// Gestion des participants
// ======================================================

// Afficher les détails d'un participant
function viewParticipant(id) {
    if (id) {
        window.location.href = 'participants_view.php?id=' + id;
    }
}

// Modifier un participant
function editParticipant(id) {
    if (id) {
        window.location.href = 'participants_edit.php?id=' + id;
    }
}

// Supprimer un participant
function deleteParticipant(id, name) {
    if (confirm('Êtes-vous sûr de vouloir supprimer le participant "' + name + '" ?')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

// ======================================================
// Gestion des formateurs
// ======================================================

// Modifier un formateur
function editFormateur(id) {
    if (id) {
        window.location.href = 'formateurs_edit.php?id=' + id;
    }
}

// Supprimer un formateur
function deleteFormateur(id, name) {
    if (confirm('Êtes-vous sûr de vouloir supprimer le formateur "' + name + '" ?')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

// ======================================================
// Gestion des certificats
// ======================================================

// Générer un certificat
function generateCertificate(participantId) {
    if (participantId) {
        window.location.href = 'certificats_generate.php?id=' + participantId;
    }
}

// Télécharger un certificat PDF
function downloadCertificate(id) {
    if (id) {
        window.location.href = 'certificats_download.php?id=' + id;
    }
}

// Envoyer un certificat par email
function sendCertificateByEmail(id) {
    if (confirm('Envoyer ce certificat par email au participant ?')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'certificats_send.php';
        form.innerHTML = '<input type="hidden" name="certificat_id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

// ======================================================
// Gestion des emails
// ======================================================

// Sélectionner tous les participants
function selectAllParticipants() {
    var checkboxes = document.querySelectorAll('input[name="participants[]"]');
    var selectAll = document.getElementById('selectAll');
    
    if (selectAll) {
        checkboxes.forEach(function(checkbox) {
            checkbox.checked = selectAll.checked;
        });
    }
}

// Compter les participants sélectionnés
function countSelectedParticipants() {
    var checkboxes = document.querySelectorAll('input[name="participants[]"]:checked');
    var count = document.getElementById('selectedCount');
    if (count) {
        count.textContent = checkboxes.length + ' participant(s) sélectionné(s)';
    }
    return checkboxes.length;
}

// ======================================================
// Gestion des absences
// ======================================================

// Marquer un participant comme présent/absent
function togglePresence(participantId, date, statut) {
    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = 
        '<input type="hidden" name="action" value="toggle">' +
        '<input type="hidden" name="participant_id" value="' + participantId + '">' +
        '<input type="hidden" name="date" value="' + date + '">' +
        '<input type="hidden" name="statut" value="' + statut + '">';
    document.body.appendChild(form);
    form.submit();
}

// ======================================================
// Notifications
// ======================================================

// Marquer une notification comme lue
function markNotificationAsRead(id) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'notifications_mark_read.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            location.reload();
        }
    };
    xhr.send('id=' + id);
}

// Marquer toutes les notifications comme lues
function markAllNotificationsAsRead() {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'notifications_mark_all_read.php', true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            location.reload();
        }
    };
    xhr.send();
}

// ======================================================
// Exportations
// ======================================================

// Exporter en PDF
function exportPDF(module) {
    window.location.href = 'exports/export_pdf.php?module=' + module;
}

// Exporter en Excel
function exportExcel(module) {
    window.location.href = 'exports/export_excel.php?module=' + module;
}

// ======================================================
// Impression
// ======================================================

// Imprimer la page
function printPage() {
    window.print();
}

// Imprimer un module spécifique
function printModule(module, id) {
    var url = 'exports/print.php?module=' + module;
    if (id) {
        url += '&id=' + id;
    }
    var printWindow = window.open(url, '_blank');
    printWindow.onload = function() {
        printWindow.print();
    };
}

// ======================================================
// Recherche globale
// ======================================================

// Recherche en temps réel
function liveSearch() {
    var searchInput = document.getElementById('globalSearch');
    if (searchInput) {
        var query = searchInput.value;
        if (query.length >= 2) {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'modules/search.php?q=' + encodeURIComponent(query), true);
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    document.getElementById('searchResults').innerHTML = xhr.responseText;
                    document.getElementById('searchResults').style.display = 'block';
                }
            };
            xhr.send();
        } else {
            document.getElementById('searchResults').style.display = 'none';
        }
    }
}

// ======================================================
// Gestion des paramètres
// ======================================================

// Prévisualiser le logo
function previewLogo(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var preview = document.getElementById('logoPreview');
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ======================================================
// Gestion des fichiers
// ======================================================

// Télécharger un fichier
function downloadFile(url, filename) {
    var a = document.createElement('a');
    a.href = url;
    a.download = filename || '';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

// ======================================================
// Utilitaires divers
// ======================================================

// Confirmation avant action
function confirmAction(message, callback) {
    if (confirm(message || 'Êtes-vous sûr de vouloir effectuer cette action ?')) {
        if (typeof callback === 'function') {
            callback();
        }
        return true;
    }
    return false;
}

// Afficher un toast de notification
function showToast(message, type) {
    var toast = document.createElement('div');
    toast.className = 'toast align-items-center text-white border-0 position-fixed bottom-0 end-0 m-3';
    toast.role = 'alert';
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    var bgClass = 'bg-' + (type || 'primary');
    toast.innerHTML = 
        '<div class="d-flex">' +
        '<div class="toast-body">' + message + '</div>' +
        '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
        '</div>';
    
    document.body.appendChild(toast);
    var bsToast = new bootstrap.Toast(toast, { delay: 3000 });
    bsToast.show();
}
