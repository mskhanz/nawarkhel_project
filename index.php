<?php
require __DIR__ . '/db.php';

// Helper to safely query lookup tables
function safeQuery($pdo, $sql) {
    try {
        return $pdo->query($sql)->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}
include 'header.php';
$villages = safeQuery($pdo, "SELECT id,name FROM villages ORDER BY name");
$edu      = safeQuery($pdo, "SELECT id,name FROM education_levels ORDER BY id");
$specs    = safeQuery($pdo, "SELECT id,name FROM specializations ORDER BY id");
$occs     = safeQuery($pdo, "SELECT id,name FROM occupations ORDER BY id");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Nawarkhel Family History Form</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .section-title{border-bottom:2px solid #eee;margin-top:2rem;margin-bottom:1rem;padding-bottom:.25rem}
    .help{font-size:.9rem;color:#666}
    .chip{display:inline-block;border:1px solid #ddd;border-radius:999px;padding:.25rem .6rem;margin:.2rem .2rem}
    .table-sm input, .table-sm select { min-width: 140px; }
  </style>
</head>
<body class="bg-light">
<div class="container py-8">
  <h3 class="mb-8">📜 Nawarkhel Family History Form </h3>

  <form class="card p-4" method="post" action="submit.php" enctype="multipart/form-data">

    <!-- Photograph -->
    <div class="section-title h5">🖼️ Photograph<br>براہِ کرم وہ تمام نوار خیل افراد یہ فارم پُر کریں جن کے پاس شناختی کارڈ موجود ہے۔
</div>
    <div class="mb-8">
      <label class="form-label">Passport-size Photo (male applicant)</label>
      <input type="file" class="form-control" name="photo" accept="image/*">
      <div class="help">JPEG/PNG up to ~5MB recommended.</div>
    </div>
    <!-- Section A -->
    <div class="section-title h5">Section A: Personal Information</div>
    <div class="row g-3">
	<div class="col-md-3">
        <label class="form-label">CNIC / ID No.</label>
        <input name="cnic" id="cnic" class="form-control" 
               placeholder="12345-1234567-1" 
               pattern="\d{5}-\d{7}-\d{1}" 
               required>
        <div class="help">Format: 12345-1234567-1</div>
      </div>
      <div class="col-md-3"><label class="form-label">Full Name</label><input name="full_name" class="form-control" required></div>
     <!--<div class="col-md-3"><label class="form-label">Father’s Name</label><input name="father_name" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Grandfather’s Name</label><input name="grandfather_name" class="form-control"></div> -->
      <div class="col-md-3"><label class="form-label">Date of Birth</label><input type="date" name="dob" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label">Place of Birth</label><input name="pob" class="form-control" required></div>
      
     <!-- <div class="col-md-3"><label class="form-label">Gender</label><select name="gender" class="form-select"><option>Male</option><!--<option>Female</option></select></div>-->
      <div class="col-md-3"><label class="form-label">Blood Group</label><select name="blood_group" class="form-select" required>
	  <option>A+</option>
	  <option>A-</option>
	  <option>B+</option>
	  <option>B-</option>
	  <option>AB+</option>
	  <option>O+</option>
	  <option>O-</option>
	  <option>N/A</option>
	  
	  </select></div>

	<!--  <div class="col-md-3"><label class="form-label">Blood Group</label><input name="blood_group" class="form-control" placeholder="e.g., B+"></div>-->
      <div class="col-md-3"><label class="form-label">Sect</label><input name="religion_sect" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Marital Status</label>
        <select name="marital_status" class="form-select" required><option value="">Select…</option><option>Married</option><option>Single</option><option>Widower</option></select>
      </div>
      <div class="col-md-3"><label class="form-label">Village</label>
        <select name="village_id" class="form-select" required>
          <option value="">Select…</option>
          <?php foreach($villages as $v): ?>
            <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6"><label class="form-label">Current Address</label><input name="current_address" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label">Contact No.</label><input name="contact_no" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
    </div>

    <!-- Section B -->
    <div class="section-title h5">Section B: Education</div>
    <div class="mb-2">
      <?php foreach($edu as $e): ?>
        <label class="chip"><input type="checkbox" name="education_levels[]" value="<?= $e['id'] ?>"> <?= htmlspecialchars($e['name']) ?></label>
      <?php endforeach; ?>
    </div>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">Specialization Area</label>
       <select name="specialization_id" class="form-select" required><option value="">Select…</option>
          <?php foreach($specs as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
        </select>

      </div>
      <div class="col-md-4"><label class="form-label">If “Other”, specify</label><input name="specialization_other" class="form-control" ></div>
    </div>

    <!-- Section C -->
    <div class="section-title h5">Section C: Occupation & Financial Sources</div>
    <div class="mb-2">
      <?php foreach($occs as $o): ?>
        <label class="chip"><input type="checkbox" name="occupations[]" value="<?= $o['id'] ?>"> <?= htmlspecialchars($o['name']) ?></label>
      <?php endforeach; ?>
    </div>
  <!--  <div class="col-md-6"><label class="form-label">If “Other”, specify</label><input name="occupation_other" class="form-control"></div>-->

    <!-- Section D -->
    <!-- <div class="section-title h5">Section D: Land & Property Ownership</div> -->
    <!-- <div class="row g-3"> -->
      <!-- <div class="col-md-2"><label class="form-label">Agricultural Land?</label><select name="agri_has" class="form-select" required><option value="0">No</option><option value="1">Yes</option></select></div> -->
      <!-- <div class="col-md-2"><label class="form-label">Area</label><input name="agri_area" class="form-control"></div> -->
      <!-- <div class="col-md-2"><label class="form-label">Unit</label><select name="agri_unit" class="form-select"><option value="">Select…</option><option>Kanals</option><option>Jerib</option></select></div> -->
      <!-- <div class="col-md-2"><label class="form-label">Houses?</label><select name="house_has" class="form-select" required><option value="0">No</option><option value="1">Yes</option></select></div> -->
      <!-- <div class="col-md-4"><label class="form-label">House Location</label><input name="house_loc" class="form-control"></div> -->
      <!-- <div class="col-md-2"><label class="form-label">Shops/Business Units?</label><select name="shop_has" class="form-select" required><option value="0">No</option><option value="1">Yes</option></select></div> -->
      <!-- <div class="col-md-4"><label class="form-label">Shop/Business Details</label><input name="shop_details" class="form-control" ></div> -->
     <!-- <div class="col-md-6"><label class="form-label">Other Property</label><input name="other_property" class="form-control"></div>-->
    <!-- </div> -->

    <!-- Section E -->
   <!-- <div class="section-title h5">Section E: Spouse Information</div>
    <div class="row g-3">
      <div class="col-md-2"><label class="form-label">Full Name</label><input name="sp_full_name" class="form-control" required></div>
      <div class="col-md-2"><label class="form-label">Father’s Name</label><input name="sp_father_name" class="form-control"></div>
      <div class="col-md-2"><label class="form-label">Date of Birth</label><input type="date" name="sp_dob" class="form-control" required></div>
      <div class="col-md-1"><label class="form-label">Education</label><input name="sp_education" class="form-control" required></div>
      <div class="col-md-1"><label class="form-label">Occupation</label><input name="sp_occupation" class="form-control" required></div>
      <div class="col-md-2"><label class="form-label">Marriage Date</label><input type="date" name="sp_marriage_date" class="form-control" required></div>
      <div class="col-md-2"><label class="form-label">Village of Origin</label><input name="sp_village" class="form-control">
       <!-- <select name="sp_village_id" class="form-select"><option value="">Select…</option>
          <?php foreach($villages as $v): ?><option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>-->

    <!-- Section F -->
  <!--  <div class="section-title h5">Section F: Children’s Record</div>
    <div class="table-responsive">
      <table class="table table-sm align-middle" id="children-table" required>
        <thead><tr><th>Name</th><th>Gender</th><th>DOB</th><th>Age Group</th><th>Education</th><th>Occupation</th><th>Marital Status</th><th></th></tr></thead>
        <tbody></tbody>
      </table>
      <button type="button" class="btn btn-outline-primary btn-sm" id="add-child">+ Add Child</button>
    </div>-->

    <!-- Section G -->
    <div class="section-title h5">Section G: Family Lineage</div>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">1st Generation Self (Name)</label><input name="lineage[self][name]" class="form-control" required></div>
      <!--<div class="col-md-4"><label class="form-label">Self Village</label>
        <select name="lineage[self][village_id]" class="form-select"><option value="">Select…</option>
          <?php foreach($villages as $v): ?><option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['name']) ?></option><?php endforeach; ?>
        </select>
      </div>-->
      <div class="col-12"><hr></div>
      <?php
      $rels = ['2nd Generation (Father)','3rd Generation  (Grandfather)','4th Generation(Great-Grandparents)','5th Generation(Great-Grandparents)','6th Generation(Great-Grandparents)','7th Generation(Great-Grandparents)'];
      foreach($rels as $label): ?>
        <div class="col-md-4"><label class="form-label"><?= $label ?> Name)</label><input name="lineage[<?= $label ?>][name]" class="form-control"></div>
       <!-- <div class="col-md-4"><label class="form-label"><?= $label ?> Village</label>
          <select name="lineage[<?= $label ?>][village_id]" class="form-select"><option value="">Select…</option>
            <?php foreach($villages as $v): ?><option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['name']) ?></option><?php endforeach; ?>
          </select>
        </div>-->
      <?php endforeach; ?>
    </div>

    <!-- Section H -->
  <!--  <div class="section-title h5">Section H: Nawar Khel Migration History</div>
   <!-- <div class="mb-3"><label class="form-label">Family Customs / Practices</label><textarea name="customs" class="form-control"></textarea></div>-->
  <!--  <div class="mb-3"><label class="form-label">Migration History</label><textarea name="migration_history" class="form-control"></textarea></div>-->
   <!-- <div class="mb-3"><label class="form-label">Clan/Branch within Nawarkhel</label><input name="clan_branch" class="form-control"></div>-->

    <!-- Section I -->
    <!--<div class="section-title h5">Section I: Health & Medical History</div>
    <div class="row g-3">
      <div class="col-md-3"><label class="form-label">Hereditary diseases?</label><select name="hereditary_diseases" class="form-select"><option value="0">No</option><option value="1">Yes</option></select></div>
      <div class="col-md-9"><label class="form-label">Details</label><input name="disease_details" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Blood relation marriages?</label><select name="consanguinity" class="form-select"><option value="0">No</option><option value="1">Yes</option></select></div>
      <div class="col-md-9"><label class="form-label">General Health Condition</label><input name="general_health" class="form-control"></div>
    </div>-->

    <!-- Section J -->
    <div class="section-title h5">Section J: Social & Community Contributions</div>
    <div class="row g-3">
      <div class="col-md-3"><label class="form-label">Participation in Jirga/Local Council</label><select name="jirga_participation" class="form-select"><option value="0">No</option><option value="1">Yes</option></select></div>
      <div class="col-md-2"><label class="form-label">Political Affiliation</label>
	  <select name="political_affiliation" class="form-select" required>
	  <option value="ANP">ANP</option>
	  <option value="PTI">PTI</option>
	  <option value="PPPP">PPPP</option>
	  <option value="JUI-F">JUI-F</option>
	  <option value="PML-N">PML-N</option>
	  <option value="JIP">JIP</option>
	  	  <option value="N/A">N/A</option>
	  
	  </select></div>
<!--<input name="political_affiliation" class="form-control">--> 
      <div class="col-md-7"><label class="form-label">Social Work/Contributions</label><input name="social_work" class="form-control" required></div>
	  </div>
   

    <!-- Section K -->
    <div class="section-title h5">Section K: Verification & Signatures</div>
    <div class="row g-3">
      <!--<div class="col-md-4"><label class="form-label">Applicant’s Signature (name)</label><input name="applicant_signature" class="form-control"></div>-->
      <div class="col-md-4"><label class="form-label">Date</label><input type="date" name="application_date" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Verified by (Village Elder/Family Head)Name</label><input name="verified_by" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Elder Mobile No.</label><input name="signature_stamp" class="form-control" required></div>
    </div>

    <div class="mt-4"><button type="submit" class="btn btn-success">Submit</button></div>
  </form>
</div>
<script>
// CNIC format validation and auto-formatting
document.getElementById('cnic').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.length > 13) value = value.substr(0, 13);
    
    if (value.length >= 5) value = value.substr(0, 5) + '-' + value.substr(5);
    if (value.length >= 13) value = value.substr(0, 13) + '-' + value.substr(13);
    
    e.target.value = value;
});

// CNIC duplicate check function
async function checkCNICDuplicate(cnic) {
    if (cnic.length !== 15) return null; // Only check when CNIC is complete
    
    try {
        const response = await fetch('check_cnic.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'cnic=' + encodeURIComponent(cnic)
        });

        if (!response.ok) {
            throw new Error('Network response was not ok');
        }

        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error:', error);
        return null;
    }
}

// CNIC duplicate check on blur
document.getElementById('cnic').addEventListener('blur', async function(e) {
    const cnic = e.target.value;
    const data = await checkCNICDuplicate(cnic);
    
    if (data && data.status === 'error') {
        alert('Error checking CNIC: ' + data.message);
        return;
    }

    if (data && data.exists && data.id) {
        alert('This CNIC is already registered in the system. Redirecting to the existing record...');
        window.location.href = 'user_view.php?id=' + data.id;
    }
});

// Form submission validation - check CNIC duplicate before submitting
document.querySelector('form').addEventListener('submit', async function(e) {
    e.preventDefault(); // Prevent default submission
    
    const cnic = document.getElementById('cnic').value;
    const submitButton = this.querySelector('button[type="submit"]');
    
    // Disable submit button to prevent multiple submissions
    submitButton.disabled = true;
    submitButton.textContent = 'Checking...';
    
    const data = await checkCNICDuplicate(cnic);
    
    if (data && data.status === 'error') {
        alert('Error checking CNIC: ' + data.message);
        submitButton.disabled = false;
        submitButton.textContent = 'Submit';
        return;
    }

    if (data && data.exists && data.id) {
        submitButton.disabled = false;
        submitButton.textContent = 'Submit';
        alert('This CNIC is already registered in the system. Redirecting to the existing record...');
        window.location.href = 'user_view.php?id=' + data.id;
        return;
    }
    
    // No duplicate found, proceed with form submission
    submitButton.textContent = 'Submitting...';
    this.submit();
});

const addBtn = document.getElementById('add-child');
const tbody = document.querySelector('#children-table tbody');
if (addBtn && tbody) {
  addBtn.addEventListener('click', () => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><input name="children[name][]" class="form-control" required></td>
      <td><select name="children[gender][]" class="form-select" required><option value="">-</option><option>Male</option><option>Female</option></select></td>
      <td><input type="date" name="children[dob][]" class="form-control"></td>
      <td><select name="children[age_group][]" class="form-select" required><option value="">-</option><option>0–5</option><option>6–12</option><option>13–18</option><option>19–25</option><option>26–40</option><option>40+</option></select></td>
      <td><input name="children[education][]" class="form-control"></td>
      <td><input name="children[occupation][]" class="form-control"></td>
      <td>  <select name="children[marital_status][]" class="form-select"><option value="">Select…</option>
	  <option>Married</option><option>Unmaried</option></td>
      <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()">✕</button></td>
    `;
    tbody.appendChild(tr);
  });
}
</script>
</body>
</html>
<?php include 'footer.php'; ?>
