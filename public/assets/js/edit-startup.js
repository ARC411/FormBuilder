$(document).ready(function()
{
    // Memanggil form saat load pertama kali
    injectForm();

    $('#submit').hide();
    if($('#msgsuccess').html() && $('#msgsuccess').html() != "Kosong"){
        alert($('#msgsuccess').html());
    }
    $('#process-txt').change(function(){
        updateDocNo()
    });
    $('#process-txt,#device-txt').change(function()
    {
        updateInput()
        updateDocNo()
    });
    
    // Autofill data diri jika emp-id sudah ada isinya
    if ($('#empid-txt').length > 0 && $('#empid-txt').val() !== '') {
        empAuto();
    }
});

function empAuto()
{
    var empid = $.trim($("#empid-txt").val());
    if (empid.length > 0)
    {
        $.ajax({
            url: (window.BASE_URL || '/') + "home/ajaxAutofill",
            dataType:'JSON',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            data: { 'empid-txt': empid },
            success: function(data)
            {
                const element = document.getElementById("empid-lbl");
                if (!data || data.found === false) {
                    if (element) {
                        element.classList.remove("invisible");
                        element.classList.add("visible");
                    }
                    return;
                }

                var rawShift = (data.shift || data.acc || '').toString().toUpperCase();
                if (rawShift === '1') rawShift = 'A';
                else if (rawShift === '2') rawShift = 'B';
                else if (rawShift === '3') rawShift = 'C';
                if (['A', 'B', 'C'].indexOf(rawShift) !== -1 && !$('#shift-txt').val()) {
                    $('#shift-txt').val(rawShift);
                }

                if (data.empid) $('#empid-txt').val(data.empid);
                if (data.groupid && !$('#group-txt').val()) $('#group-txt').val(data.groupid);
                if (data.name && (!$('#name-txt').val() || $('#name-txt').val() === '-')) $('#name-txt').val(data.name);

                var posVal = data.positionid || data.position || data.positionname || '';
                if (posVal) {
                    $('#position-txt').val(posVal);
                }

                if (element) {
                    element.classList.remove("visible");
                    element.classList.add("invisible");
                }
            },
            error: function()
            {
                const element = document.getElementById("empid-lbl");
                if (element) {
                    element.classList.remove("invisible");
                    element.classList.add("visible");
                }
            },
        });
    }
}

function injectForm()
{
    var processVal = document.getElementById('process-form') ? document.getElementById('process-form').value : '';
    var numberVal = document.getElementById('number-edit') ? document.getElementById('number-edit').value : '';

    if(numberVal === ''){
        console.error("Gagal load form: ID (number) kosong!");
        return;
    }

    const xhr = new XMLHttpRequest();
    var urlTarget = (window.BASE_URL || '/') + "startup/edit/form?number=" + numberVal;
    
    xhr.open("GET", urlTarget, true);
    xhr.onload = (e) => {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                var modal = document.getElementById('modal')
                if(modal){
                    modal.innerHTML=xhr.responseText;
                    $('#submit').show();
                }
            } else {
                var modal = document.getElementById('modal')
                if(modal){
                    modal.innerHTML="<div class='alert alert-danger'>Gagal memuat form checklist (" + xhr.status + ").</div>";
                }
                $('#submit').hide();
                console.error("AJAX Error: ", xhr.statusText);
            }
        }
    };
    xhr.onerror = (e) => {
        console.error("Request gagal dieksekusi", xhr.statusText);
    };
    xhr.send(null);
}