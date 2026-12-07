$(document).ready(function()
{
    // Pastikan injectForm dipanggil saat halaman dimuat
    injectForm();

    $('#submit').hide();
    
    if($('#msgsuccess').html() && $('#msgsuccess').html() != "Kosong"){
        alert($('#msgsuccess').html());
    }
    
    $('#process-txt').change(function(){
        updateDocNo()
    });
    
    $('#process-txt, #device-txt').change(function()
    {
        updateInput()
        updateDocNo()
    });
    
    // Auto fill operator data on load (Untuk Start dan Finish)
    if ($('#empid-txt').length > 0 && $('#empid-txt').val() !== '') {
        empAuto('#empid-txt','#shift-txt','#group-txt','#name-txt','#position-txt','empid-lbl');
    }
    if ($('#empid2-txt').length > 0 && $('#empid2-txt').val() !== '') {
        empAuto('#empid2-txt','#shift2-txt','#group2-txt','#name2-txt','#position2-txt','empid-lbl2');
    }
});

// Fungsi untuk Set Waktu Saat Ini
function now1() { if (document.getElementById('flexCheck1').checked == true) { document.getElementById('inp1').value= Date().slice(16,24); } else { document.getElementById('inp1').value= ""; } }
function now2() { if (document.getElementById('flexCheck2').checked == true) { document.getElementById('inp2').value= Date().slice(16,24); } else { document.getElementById('inp2').value= ""; } }
function now5() { if (document.getElementById('flexCheck5').checked == true) { document.getElementById('inp5').value= Date().slice(16,24); } else { document.getElementById('inp5').value= ""; } }
function now6() { if (document.getElementById('flexCheck6').checked == true) { document.getElementById('inp6').value= Date().slice(16,24); } else { document.getElementById('inp6').value= ""; } }

// Fungsi Auto Fill Karyawan (Telah disesuaikan 5 Kolom, Normalisasi Shift A/B/C & Base URL)
function empAuto(empIdTag, shiftTag, groupTag, nameTag, positionTag, empIdlTag)
{
    var empid = $.trim($(empIdTag).val());
    if (empid.length > 0)
    {
        $.ajax({
            url: (window.BASE_URL || '/') + "home/ajaxAutofill",
            dataType:'JSON',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            data: { 'empid-txt': empid },
            success: function(data)
            {
                const element = document.getElementById(empIdlTag);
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
                if (['A', 'B', 'C'].indexOf(rawShift) !== -1 && !$(shiftTag).val()) {
                    $(shiftTag).val(rawShift);
                }

                if (data.empid) $(empIdTag).val(data.empid);
                if (data.groupid && !$(groupTag).val()) $(groupTag).val(data.groupid);
                if (data.name && (!$(nameTag).val() || $(nameTag).val() === '-')) $(nameTag).val(data.name);

                var posVal = data.positionid || data.position || data.positionname || '';
                if (posVal && positionTag) {
                    $(positionTag).val(posVal);
                }

                if (element) {
                    if ($(shiftTag).val() && $(groupTag).val()) {
                        element.classList.remove("visible");
                        element.classList.add("invisible");
                    } else {
                        element.classList.remove("invisible");
                        element.classList.add("visible");
                    }
                }
            },
            error: function()
            {
                const element = document.getElementById(empIdlTag);
                if (element) {
                    element.classList.remove("invisible");
                    element.classList.add("visible");
                }
            },
        });
    }
}

// Fungsi Kalkulasi
function calc1()
{
    var elm = document.forms["checksheet"];
    if(elm["inp4"] && elm["inp3"]){
        elm["inp4"].max=elm["inp4"].value;

        if (elm["inp3"].value != "" && elm["inp4"].value != "")
        {
            if (parseInt(elm["inp4"].value) > parseInt(elm["inp3"].value))
            {
                elm["inp4"].value = parseInt(elm["inp3"].value);
            }
            else if(parseInt(elm["inp4"].value) < 0)
            {
                elm["inp4"].value = 0;
            }
            elm["inp5"].value = parseInt(elm["inp3"].value) - parseInt(elm["inp4"].value);
        }
    }
}

// Fungsi untuk Memanggil Form Check Item (Telah disesuaikan Base URL)
function injectForm()
{
    var deviceVal = document.getElementById('device-txt') ? document.getElementById('device-txt').value : '';
    var processVal = document.getElementById('process-txt') ? document.getElementById('process-txt').value : '';
    var numberVal = document.getElementById('number-form') ? document.getElementById('number-form').value : '';

    if(deviceVal === '' || processVal === '' || numberVal === ''){
        console.error("Gagal load form: device, process, atau number kosong!");
        return;
    }

    const xhr = new XMLHttpRequest();
    var urlTarget = (window.BASE_URL || '/') + "production/edit/form?device=" + deviceVal + "&process=" + processVal + "&number=" + numberVal;
    
    xhr.open("GET", urlTarget, true);
    xhr.onload = (e) => {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                var modal = document.getElementById('modal');
                if(modal){
                    $('#modal').html(xhr.responseText);
                    $('#submit').show();
                }
            } else {
                var modal = document.getElementById('modal');
                if(modal){
                    modal.innerHTML = "<div class='alert alert-danger'>Gagal memuat form checklist (" + xhr.status + ").</div>";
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