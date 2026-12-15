@extends('admin.layouts.app') 
@section('content')
    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col"> 
                        <!-- Page pre-title -->
                        <div class="page-pretitle">
                            Overview
                        </div> 
                        <h2 class="page-title">
                            Master Admin
                        </h2> 
                    </div>
                    <div class="col-auto ms-auto">
                        <a href="{{ route('admin.vehicles.index', ['service' => 'renewal']) }}" class="btn btn-outline-secondary">
                            Back to Vehicles
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                <div class="row row-deck row-cards">
                    
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">+Add Vehicle Paper Renewal</h3>
                            </div>
                            <br>
                            @if (session('success'))
							<div class="col-sm-12">
								<div class="alert alert-success alert-dismissible fade show" role="alert">
									{{ session('success') }}
									<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
								</div>

							</div>
                            @endif
                            @if (session('error'))
                                <div class="col-sm-12">
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        {{ session('error') }}
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>

                                </div>
                            @endif
                            <div class="col-12 mt-2 ps-2">
                                <fieldset class="form-fieldset">
                                    <form class="row g-3" method="POST" action="{{ route('admin.vehicle.renewal.store') }}" enctype="multipart/form-data">
										@csrf
                                    
										<div class="col-sm-6 col-md-6">
											<label for="inputLastName" class="form-label">Owner's Email Address<span style="color:red;">*</span></label>
											<!--<input required type="text" name="owneremail" class="form-control" id="email" placeholder="Owner's Email Address">-->
											<select required name="owneremail" id="owneremail" class="form-select">
												<option disabled selected="selected" value="">-- Select Owner Email --</option>
												@foreach($userEmail as $userEmail) 
    												@if($userEmail->email !== null)
                                                        <option value="{{$userEmail->email}}"> {{$userEmail->email}} </option>
                                                    @endif
												@endforeach
											</select>
										</div>
										<div class="col-sm-6 col-md-6">
											<label for="inputFullName" class="form-label">Owner's Full Name<span style="color:red;">*</span></label>
											<input  required type="text" name="ownerfullname" class="form-control" id="fullname" placeholder="Owner's Full Name">		
										</div>

										{{-- Shown once an owner with vehicles on record is chosen; filled by the script below. --}}
										<div class="col-12 d-none" id="copyVehicleRow">
											<div class="alert alert-info mb-0">
												<label for="copy_from_id" class="form-label mb-1"><b>This owner already has vehicles on record.</b> Copy details and documents from:</label>
												<select name="copy_from_id" id="copy_from_id" class="form-select"></select>
												<small class="text-muted d-block mt-1">The fields below are filled from the chosen vehicle. Check them and change anything that is different. Documents on file are reused unless you upload a new one.</small>
											</div>
										</div>
										<div class="col-12 d-none" id="ownerLookupStatus"></div>
										
                                        <div class="col-md-12">
											<label for="inputState" class="form-label">Select Category of Vehicle <span style="color:red;">*</span></label>
											
                                            <select required name="category" id="inputState" class="form-select">
												<option disabled selected="selected" value="">-- Select Category of Vehicle--</option>
												@foreach($vehcileType as $vehicleList) 
												<option value="{{$vehicleList->id}}"> {{$vehicleList->name}} </option>
												@endforeach
											</select>
											@error('category')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>

										<div class="col-sm-6 col-md-4">
											<label for="inputFirstName" class="form-label">Vehicle Make (e.g Toyota) <span style="color:red;">*</span></label>
											<input required type="text" name="vehiclemake" class="form-control" id="vehiclemake" placeholder="Vehicle Make (e.g Toyota)">
											@error('vehiclemake')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div> 

										<div class="col-sm-6 col-md-4">
											<label for="inputLastName" class="form-label">Vehicle Model (e.g Corolla) <span style="color:red;">*</span></label>
											<input required type="text" name="vehiclemodel" class="form-control" id="vehiclemodel" placeholder="Vehicle Model (e.g Corolla)">
											@error('vehiclemodel')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
										<div class="col-sm-6 col-md-4">
											<label for="inputEmail" class="form-label">Year of Make (e.g 2000)</label>
											
                                            <select name="year_of_make" id="inputState" class="form-select">
                                                <option selected="selected" disabled>-- select year </option>
                                                <option value="2000">2000</option>
                                                <option value="2001">2001</option>
                                                <option value="2002">2002 </option>
                                                <option value="2003">2003</option>
                                                <option value="2004">2004</option>
                                                <option value="2005"> 2005 </option>
                                                <option value="2006">2006</option>
                                                <option value="2007">2007</option>
                                                <option value="2008"> 2008 </option>
                                                <option value="2009">2009</option>
                                                <option value="2010">2010</option>
                                                <option value="2011"> 2011 </option>
                                                <option value="2012">2012</option>
                                                <option value="2013">2013</option>
                                                <option value="2014"> 2014 </option>
                                                <option value="2015">2015</option>
                                                <option value="2016">2016</option>
                                                <option value="2017"> 2017 </option>
                                                <option value="2018">2018</option>
                                                <option value="2019">2019</option>
                                                <option value="2020"> 2020 </option>
                                                <option value="2021">2021</option>
                                                <option value="2022">2022</option>
                                                <option value="2023"> 2023 </option>
                                                <option value="2024"> 2024 </option>
                                                <option value="2025"> 2025 </option>
                                                <option value="2026"> 2026 </option>
                                                <option value="2027"> 2027 </option>
                                                <option value="2028"> 2028 </option>
                                                <option value="2029"> 2029 </option>
                                                <option value="2030"> 2030 </option>
                                                <option value="2031"> 2031 </option>
                                                <option value="2032"> 2032 </option>
                                                <option value="2033"> 2033 </option>
                                                <option value="2034"> 2034 </option>
                                                <option value="2035"> 2035 </option>
                                                <option value="2036"> 2036 </option>
                                                <option value="2037"> 2037 </option>
                                                <option value="2038"> 2038 </option>
                                                <option value="2039"> 2039 </option>
                                                <option value="2040"> 2040 </option>
                                            </select>
											@error('year0fmake')
												<span class="text-danger">{{ $message }}</span>
											@enderror

									    </div>
										<div class="col-sm-6 col-md-4">
											<label for="inputPassword" class="form-label">Registration/Plate Number <span style="color:red;">*</span></label>
											<input required type="text" class="form-control" name="platenumber" id="platenumber" placeholder="Registration/Plate Number">
											@error('platenumber')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
										<div class="col-sm-6 col-md-4">
											<label for="inputAddress" class="form-label">Chassis Number</label>
											<input  type="text" class="form-control" name="chassisnumber" id="chassisnumber" placeholder="Chassis Number">
											@error('chassisnumber')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
										<div class="col-sm-6 col-md-4">
											<label for="inputAddress2" class="form-label">Engine Number</label>
											<input  type="text" class="form-control" name="enginenumber" id="enginenumber" placeholder="Engine Number ">
											@error('enginenumber')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
                                        <div class="col-sm-6 col-md-6">
											<label for="inputState" class="form-label">Select Color <span style="color:red;">*</span></label>
											<select required name="vehiclecolor" id="inputState" class="form-select">
												<option selected="selected" value="">-- Select Color--</option>
                                                <option value="Ash">Ash</option>
                                                <option value="Black">Black</option>
                                                <option value="Blue">Blue</option>
                                                <option value="Brown">Brown</option>
                                                <option value="Cream">Cream</option>
                                                <option value="Custom">Custom</option>
                                                <option value="Gold">Gold</option>
                                                <option value="Green">Green</option>
                                                <option value="Grey">Grey</option>
                                                <option value="Indigo">Indigo</option>
                                                <option value="Lemon">Lemon</option>
                                                <option value="Maroon">Maroon</option>
                                                <option value="Orange">Orange</option>
                                                <option value="Pink">Pink</option>
                                                <option value="Purple">Purple</option>
                                                <option value="Red">Red</option>
                                                <option value="Silver">Silver</option>
                                                <option value="Sky Blue">Sky Blue</option>
                                                <option value="Violet">Violet</option>
                                                <option value="White">White</option>
                                                <option value="Wine">Wine</option>
                                                <option value="Yellow">Yellow</option>
											</select>
											@error('vehiclecolor')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
                                        <div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> Name written on Vehicle Paper <span style="color:red;">*</span></label>
											<input required  type="text" class="form-control" name="vehiclename" id="enginenumber" placeholder="Vehicle Name"> 
											@error('vehiclelicense')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
                                        <div class="col-sm-6 col-md-6">
											<label for="inputState" class="form-label">What type of Name is on your document?</label>
											<select name="vehicledocumentname" id="inputState" class="form-select">
												<option selected="selected" disabled>-- select -- </option>
                                                <option value="Individual Name Only">Individual Name Only</option>
                                                <option value="Individual & Company Name">Individual & Company Name</option>
                                                <option value="Company Name Only"> Company Name Only </option>
											</select>
											@error('vehicledocumentname')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
                                        <div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> Owners' Phone Number  <span style="color:red;">*</span></label>
											<input  type="text" class="form-control" name="ownersphonenumber" id="ownersphonenumber" placeholder="Phone of Vehicle">
											@error('ownersphonenumber')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
                                        <div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label">Registered Address of Vehicle </label>
											<input  type="text" class="form-control" name="registeredaddressofvehicle" id="registeredaddressofvehicle" placeholder="Address of Vehicle">
											@error('registeredaddressofvehicle')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
										<div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> Email Address</label>
											<input  type="email" class="form-control" name="emailAddress" id="emailAddress" placeholder="Address of Vehicle">
											@error('emailAddress')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>

										<hr>
                                        <h6 class="mb-0 text-uppercase"><b>Expiry Dates Of Documents</b></h6>

										<div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> Vehicle License </label>
											<input  type="date" class="form-control" name="vehiclelicenseexpiry" id="vehiclelicenseexpiry" >
											@error('vehiclelicenseexpiry')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>

                                        <div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> Insurance  </label>
											<input  type="date" class="form-control" name="insuranceexpiry" id="insuranceexpiry" >
											@error('insuranceexpiry')
												<span class="text-danger">{{ $message }}</span>

										@enderror
										</div>

                                        <div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> Road Worthiness  </label>
											<input  type="date" class="form-control" name="roadworthinessexpiry" id="roadworthinessexpiry" >
											@error('roadworthinessexpiry')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
                                        <div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> Hackney Permit (if applicable) </label>
											<input  type="date" class="form-control" name="hackneypermitexpiry" id="hackneypermitexpiry" >
        									@error('hackneypermitexpiry')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
										<div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> State Carriage Permit  (if applicable) </label>
											<input  type="date" class="form-control" name="statecarriagepermitexpiry" id="statecarriagepermitexpiry" >
											@error('statecarriagepermitexpiry')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
                                        <div class="col-sm-6 col-md-6">
											<label for="inputAddress2" class="form-label"> Mid-Year Permit  (if applicable) </label>
											<input  type="date" class="form-control" name="hackneydutypermitexpiry" id="hackneydutypermitexpiry" >
											@error('hackneydutypermitexpiry')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
                                        <div class="col-md-12 ">
											<label for="inputAddress2" class="form-label"> Local Government Permit  (if applicable) </label>
											<input  type="date"  class="form-control"  name="localgovernmentpermitexpiry" id="localgovernmentpermitexpiry" >
											@error('localgovernmentpermitexpiry')
												<span class="text-danger">{{ $message }}</span>
											@enderror
										</div>
										<br>
										<hr>
										<div class="card radius-10 mb-3">
											<div class="card-body">
												<div class="card-title">
													<p class="mb-0"><b>Upload Expired Documents, and Means of ID  </b></p>
												</div>
												<hr/>
												<div class="row">
													<div class="col-md-6 mb-3">
														<label for="inputAddress2" class="form-label">Vehicle License Papers </label> 
														<input class="form-control" id="fancy-file-upload" type="file" name="vehiclelicensepapers" >
														<small class="text-muted d-block on-file" data-doc="vehiclelicensepapers"></small>
														@error('vehiclelicensepapers')
															<span class="text-danger">{{ $message }}</span>
														@enderror
													</div>
													<div class="col-md-6 mb-3">
														<label for="inputAddress2" class="form-label">Insurance Papers </label>  
														<input class="form-control" id="fancy-file-upload" type="file" name="insurancepapers" >
														<small class="text-muted d-block on-file" data-doc="insurancepapers"></small>
														@error('insurancepapers')
															<span class="text-danger">{{ $message }}</span>
														@enderror
													</div>
													<div class="col-md-6 mb-3">
														<label for="inputAddress2" class="form-label">Road Worthiness Papers </label> 
														<input class="form-control" id="fancy-file-upload" type="file" name="roadworthinesspapers" >
														<small class="text-muted d-block on-file" data-doc="roadworthinesspapers"></small>
														@error('roadworthinesspapers')
															<span class="text-danger">{{ $message }}</span>
														@enderror
													</div>
													<div class="col-md-6 mb-3">
														<label for="inputAddress2" class="form-label">Hackney Permit (if applicable) </label>  
														<input class="form-control" id="fancy-file-upload" type="file" name="hackneypermitpaper" >
														<small class="text-muted d-block on-file" data-doc="hackneypermitpaper"></small>
														
													</div>
													<div class="col-md-6 mb-3">
														<label for="inputAddress2" class="form-label">State Carriage Permit (if applicable) </label>  
														<input  class="form-control" id="fancy-file-upload" type="file" name="statecarriagepermit"  >
														<small class="text-muted d-block on-file" data-doc="statecarriagepermit"></small>
														
													</div>
													<div class="col-md-6 mb-3">
														<label for="inputAddress2" class="form-label">Mid-Year Permit (if applicable) </label>  
														<input  class="form-control" id="fancy-file-upload" type="file" name="midyearpermit"  >
														<small class="text-muted d-block on-file" data-doc="midyearpermit"></small>
													
													</div>
													<div class="col-md-6 mb-3">
														<label for="inputAddress2" class="form-label">Local Government Permit (if applicable) </label>  
														<input  class="form-control" id="fancy-file-upload" type="file" name="localgovernmentpermit"  >
														<small class="text-muted d-block on-file" data-doc="localgovernmentpermit"></small>
														
													</div>
													<div class="col-md-6 mb-3">
														<label for="inputAddress2" class="form-label">Means of ID</label>  <br>
														<input  class="form-control" id="fancy-file-upload" type="file" name="meansofid" >
														<small class="text-muted d-block on-file" data-doc="meansofid"></small>
														@error('meansofid')
															<span class="text-danger">{{ $message }}</span>
														@enderror
													</div>
												</div>
											</div>
										</div>
 
                                        
										<div class="col-12 mt-10">
											<button type="submit" class="btn btn-primary px-5">Submit</button>
										</div>
									</form>
                                </fieldset>
                           </div>                                                
                        </div>
                    </div>

               </div>

            </div>

        </div> 
    </div>
</div>

<script>
// Fill the form from the chosen owner's account and their existing vehicles.
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form[action="{{ route('admin.vehicle.renewal.store') }}"]');
    const ownerSelect = document.getElementById('owneremail');
    const copyRow = document.getElementById('copyVehicleRow');
    const copySelect = document.getElementById('copy_from_id');
    const status = document.getElementById('ownerLookupStatus');
    const lookupUrl = @json(route('admin.vehicle.renewal.ownerDetails'));
    let vehicles = [];

    const field = name => form.querySelector('[name="' + name + '"]');
    function setValue(name, value) {
        const el = field(name);
        if (!el) return;
        value = value === null || value === undefined ? '' : String(value).trim();
        if (el.tagName === 'SELECT') {
            const match = Array.from(el.options).find(o => o.value.trim() === value);
            el.value = match ? match.value : '';
            if (!match) el.selectedIndex = 0;
        } else {
            el.value = value;
        }
    }
    function showStatus(text, cls) {
        status.className = 'col-12' + (text ? '' : ' d-none');
        status.innerHTML = text ? '<div class="alert alert-' + cls + ' mb-0 py-2">' + text + '</div>' : '';
    }
    function showDocuments(docs) {
        form.querySelectorAll('.on-file').forEach(function (note) {
            const url = docs && docs[note.dataset.doc];
            note.innerHTML = url
                ? 'On file: <a href="#" data-bs-toggle="modal" data-bs-target="#documentPreviewModal" data-preview-url="' + url + '" data-preview-title="Document on file">preview</a>. Leave empty to reuse it.'
                : '';
        });
    }
    function applyVehicle(id) {
        const v = vehicles.find(x => String(x.id) === String(id));
        Object.entries(v ? v.fields : {}).forEach(([name, value]) => setValue(name, value));
        if (!v) {
            ['category','vehiclemake','vehiclemodel','year_of_make','platenumber','chassisnumber','enginenumber','vehiclecolor','vehiclename','vehicledocumentname',
             'vehiclelicenseexpiry','insuranceexpiry','roadworthinessexpiry','hackneypermitexpiry','statecarriagepermitexpiry','hackneydutypermitexpiry','localgovernmentpermitexpiry']
                .forEach(n => setValue(n, ''));
        }
        showDocuments(v ? v.documents : {});
    }

    ownerSelect.addEventListener('change', function () {
        const email = ownerSelect.value;
        vehicles = [];
        copyRow.classList.add('d-none');
        copySelect.innerHTML = '';
        showDocuments({});
        if (!email) return;
        showStatus('Loading owner details…', 'secondary');

        fetch(lookupUrl + '?email=' + encodeURIComponent(email), { headers: { 'Accept': 'application/json' } })
            .then(r => r.ok ? r.json() : Promise.reject(r))
            .then(function (data) {
                setValue('ownerfullname', data.owner.fullname);
                setValue('ownersphonenumber', data.owner.phone);
                setValue('registeredaddressofvehicle', data.owner.address);
                setValue('emailAddress', data.owner.email);
                vehicles = data.vehicles || [];

                if (vehicles.length) {
                    copySelect.innerHTML = vehicles.map(v => '<option value="' + v.id + '"></option>').join('')
                        + '<option value="">New vehicle (start blank)</option>';
                    vehicles.forEach((v, i) => { copySelect.options[i].textContent = v.label; });
                    copySelect.value = vehicles[0].id;
                    copyRow.classList.remove('d-none');
                    applyVehicle(vehicles[0].id);
                    showStatus('', '');
                } else {
                    applyVehicle(null);
                    showStatus('Owner details filled in. This owner has no vehicles on record yet, so enter the vehicle details below.', 'info');
                }
            })
            .catch(() => showStatus('Could not load this owner\'s details. Please fill the form in manually.', 'warning'));
    });

    copySelect.addEventListener('change', () => applyVehicle(copySelect.value));
});
</script>
@endsection