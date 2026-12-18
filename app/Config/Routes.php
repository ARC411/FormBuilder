<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ==========================================================
// 1. AUTHENTICATION & DEFAULT
// ==========================================================
$routes->get('/', 'Auth::index', ['priority' => 1]);
$routes->get('/login', 'Auth::index');
$routes->post('/login', 'Auth::login');
$routes->get('/logout', 'Auth::logout');
$routes->get('/forbidden', 'Auth::forbidden');
$routes->get('/manifest.webmanifest', 'Pwa::manifest');
$routes->get('/pwa/ca-cert', 'Pwa::caCert');
$routes->get('auth/cek_role', 'Auth::cek_role');
$routes->cli('cronjob/closeweeklydata', 'Cronjob::closeWeeklyData');
$routes->cli('cronjob/synclongholiday', 'Cronjob::syncLongHoliday');

// ==========================================================
// 2. CORE MODULES: PRODUCTION
// ==========================================================
$routes->get('/production', 'Production::index');
$routes->get('/production/datatable', 'Production::datatable');
$routes->get('/production/data', 'Production::dataProduction');
$routes->get('/production/form', 'Production::formInputProduction');
$routes->post('/production', 'Production::createProduction');
$routes->post('/production/update', 'Production::createProduction');
$routes->get('/production/edit/form', 'Production::formEdit');
$routes->get('/production/edit/(:num)', 'Production::edit/$1');
$routes->get('/productions/history/(:num)', 'Production::productionByNumber/$1');
$routes->delete('/production/(:num)', 'Production::deleteProduction/$1');

// ==========================================================
// 3. CORE MODULES: STARTUP
// ==========================================================
$routes->get('/startup', 'Startup::index');
$routes->get('/startup/data', 'Startup::dataStartup');
$routes->get('/startup/estafet-state', 'Startup::estafetState');
$routes->get('/startup/form', 'Startup::formInputStartup');
$routes->post('/startup', 'Startup::createStartup');
$routes->post('/startup/create', 'Startup::createStartup');
$routes->post('/startup/update', 'Startup::createStartup');
$routes->post('/startup/update/(:num)', 'Startup::createStartup');
$routes->get('/startup/edit/form', 'Startup::formEdit');
$routes->get('/startup/edit/(:num)', 'Startup::edit/$1');
$routes->get('/startup/history/(:num)', 'Startup::startupByNumber/$1');
$routes->get('/startup/startupByNumber/(:num)', 'Startup::startupByNumber/$1');
$routes->delete('/startup/(:num)', 'Startup::deleteStartup/$1');
$routes->post('startup/request-edit/(:num)', 'Startup::requestEdit/$1');
$routes->post('startup/unlock-edit/(:num)', 'Startup::unlockEdit/$1');
$routes->post('startup/request-reject/(:num)', 'Startup::requestReject/$1');

// ==========================================================
// 4. CORE MODULES: FOREGOING
// ==========================================================
$routes->get('/foregoing', 'Foregoing::index');
$routes->get('/foregoing/data', 'History::dataForegoing');
$routes->get('/foregoing/form', 'Foregoing::formInputForegoing');
$routes->post('/foregoing', 'Foregoing::createForegoing');
$routes->post('/foregoing/create', 'Foregoing::createForegoing');
$routes->post('/foregoing/update', 'Foregoing::createForegoing');
$routes->post('/foregoing/update/(:num)', 'Foregoing::createForegoing');
$routes->get('/foregoing/edit/form', 'Foregoing::formEdit');
$routes->get('/foregoing/edit/(:num)', 'Foregoing::edit/$1');
$routes->get('/foregoing/history/(:num)', 'History::foregoingByNumber/$1');
$routes->delete('/foregoing/(:num)', 'Foregoing::deleteForegoing/$1');
$routes->post('foregoing/request-edit/(:num)', 'Foregoing::requestEdit/$1');
$routes->post('foregoing/unlock-edit/(:num)', 'Foregoing::unlockEdit/$1');
$routes->post('foregoing/request-reject/(:num)', 'Foregoing::requestReject/$1');

// ==========================================================
// 5. GENERAL FEATURES (Input, History, Log Activity)
// ==========================================================
$routes->get('/home', 'LotHistory::index');
$routes->get('/home/datatable', 'LotHistory::datatable');
$routes->get('/log-activity', 'LogActivity::index');
$routes->get('/input', 'Input::index');
$routes->get('/input/server-date', 'Input::serverDate');
$routes->get('/input/note-form/(:any)', 'Input::formStandard/$1');
$routes->get('/history', 'History::index');
$routes->get('/documentation', 'FormBuilder::blueprintStudio');
$routes->get('/docs', 'FormBuilder::blueprintStudio');
$routes->get('/history/export/ff-d2-001', 'History::exportFF_D2_001');
$routes->get('history/revisions', 'History::getRevisions');
$routes->get('history/data', 'History::getDataTable');

// ==========================================================
// 6. APPROVAL SYSTEM
// ==========================================================
$routes->get('/approve', 'Approval::index');
$routes->get('/approve-form', 'Approval::formApproval');
$routes->match(['POST', 'PUT', 'PATCH'], '/approve', 'Approval::updateApproval');
$routes->match(['POST', 'PUT', 'PATCH'], '/approve/(:any)', 'Approval::updateApproval');
$routes->get('/approval/history/(:any)', 'Approval::approvalById/$1');
$routes->get('/approval/weekly', 'Approval::weekly');
$routes->get('/approval/getWeeklyMachines', 'Approval::getWeeklyMachines');
$routes->post('/approval/processWeekly', 'Approval::processWeekly');
$routes->post('/approval/rejectWeeklyStartup', 'Approval::rejectWeeklyStartup');
$routes->get('/approval/detail_mingguan/(:num)', 'Approval::detail_mingguan/$1');
$routes->get('/approval/weekly_form/(:segment)', 'Approval::weekly_form/$1');
$routes->get('/approval/detail_production/(:num)', 'Approval::detail_production/$1');
$routes->get('/approval/sync_production', 'Approval::syncProduction');
$routes->get('/approval/([a-zA-Z0-9]+)', 'Home::approval/$1');

// ==========================================================
// 7. MASTER DATA: DEVICE
// ==========================================================
$routes->get('/device', 'Device::index');
$routes->get('/device/list', 'Device::listDevice');
$routes->get('/device/add', 'Device::createDeviceForm');
$routes->post('/device', 'Device::createDevice');
$routes->get('/device/edit/(:num)', 'Device::updateDeviceForm/$1');
$routes->post('/device/update', 'Device::updateDevice');
$routes->delete('/device/([0-9]+)', 'Device::deleteDevice/$1');

// ==========================================================
// 8. MASTER DATA: PROCESS
// ==========================================================
$routes->get('/process', 'Process::index');
$routes->get('/process/list', 'Process::listProcess');
$routes->get('/process/detail', 'Process::detail');
$routes->get('/process/add', 'Process::addProcess');
$routes->post('/process', 'Process::createProcess');
$routes->get('/process/edit/(:num)', 'Process::updateProcessForm/$1');
$routes->post('/process/update', 'Process::updateProcess');
$routes->delete('/process/([0-9]+)', 'Process::deleteProcess/$1');

// ==========================================================
// 9. MASTER DATA: MACHINE LIST
// ==========================================================
$routes->get('/machine', 'Machine::index');
$routes->get('/machine/list', 'Machine::getList');
$routes->get('/machine/get-processes', 'Machine::getProcessesByDevice');
$routes->post('/machine/save', 'Machine::save');
$routes->post('machine/auto-register', 'Machine::autoRegister');
$routes->get('/machine/edit/(:num)', 'Machine::editMachineForm/$1');
$routes->post('/machine/update', 'Machine::updateMachine');
$routes->delete('/machine/(:num)', 'Machine::deleteMachine/$1');

// ==========================================================
// 10. EXPORT & DATA CLEANSING
// ==========================================================
$routes->get('/history/exportExcel', 'History::exportExcel');
$routes->get('/history/exportPDF', 'History::exportPDF');
$routes->get('/cleansing', 'Cleansing::index');
$routes->post('/cleansing/execute', 'Cleansing::execute');
$routes->get('/cleansing/shiftc', 'Cleansing::shiftc');
$routes->match(['GET', 'POST'], '/cleansing/shiftc/execute', 'Cleansing::executeShiftc');

// ==========================================================
// 11. TESTING & UTILITIES
// ==========================================================
$routes->match(['GET', 'POST'], 'home/ajaxAutofill', 'Home::ajaxAutofill');
$routes->get('/testing', 'Test::testEmp');
$routes->get('/test2/([a-zA-Z0-9]+)/([a-zA-Z0-9]+)', 'Test::testStartup/$1/$2');

// ==========================================================
// 12. FORM BUILDER (DYNAMIC PARAMETER)
// ==========================================================
$routes->get('form-builder', 'FormBuilder::index');
$routes->get('form-builder/get-processes', 'FormBuilder::getProcesses');
$routes->post('form-builder/load', 'FormBuilder::loadForm');
$routes->post('form-builder/save', 'FormBuilder::saveParameter');
$routes->post('form-builder/save-tree', 'FormBuilder::saveTreeParameter');
$routes->post('form-builder/delete', 'FormBuilder::deleteParameter');
$routes->post('form-builder/up-revisi', 'FormBuilder::upRevisi');
$routes->post('form-builder/row-save', 'FormBuilder::saveMatrixRow');
$routes->post('form-builder/row-delete', 'FormBuilder::deleteMatrixRow');
$routes->post('form-builder/row-move', 'FormBuilder::moveMatrixRow');
$routes->post('form-builder/param-move', 'FormBuilder::moveParameter');
$routes->get('form-builder/preview', 'FormBuilder::previewForm');
$routes->post('form-builder/clone-from', 'FormBuilder::cloneFromProcess');
$routes->post('form-builder/restore-revisi', 'FormBuilder::restoreRevision');
$routes->post('form-builder/save-sop-note', 'FormBuilder::saveSopNote');
$routes->post('form-builder/save-preset-config', 'FormBuilder::savePresetConfig');
$routes->post('form-builder/save-model-std-targets', 'FormBuilder::saveModelStdTargets');
$routes->post('form-builder/save-history-config', 'FormBuilder::saveHistoryConfig');
$routes->post('form-builder/add-table', 'FormBuilder::addTable');
$routes->post('form-builder/edit-table-type', 'FormBuilder::editTableType');
$routes->post('form-builder/move-params-table', 'FormBuilder::moveParamsToTable');
$routes->post('form-builder/delete-table', 'FormBuilder::deleteTable');
$routes->post('form-builder/parse-upload', 'FormBuilder::parseUpload');
$routes->post('form-builder/apply-upload', 'FormBuilder::applyParsedUpload');
$routes->post('form-builder/import-csv', 'FormBuilder::importCsv');
$routes->get('form-builder/export-csv', 'FormBuilder::exportCsv');
$routes->get('form-builder/export-hardcode', 'FormBuilder::exportHardcode');
$routes->get('form-builder/blueprint-studio', 'FormBuilder::blueprintStudio');
$routes->match(['GET', 'POST'], 'form-builder/render-input', 'FormBuilder::renderOperatorForm');

// ==========================================================
// 13. MASTER DATA: MODEL LIST
// ==========================================================
$routes->get('model/list', 'ModelData::getList');
$routes->post('model/auto-register', 'ModelData::autoRegister');
$routes->post('model/save', 'ModelData::saveModel');
$routes->post('model/save-standards', 'ModelData::saveStandards');
$routes->post('model/delete', 'ModelData::deleteModel');

// ==========================================================
// 14. FORM SOSIALISASI (EC-EG-001)
// ==========================================================
$routes->get('/sosialisasi', 'Socialization::index');
$routes->get('/sosialisasi/my-forms', 'Socialization::myForms');
$routes->get('/sosialisasi/create', 'Socialization::create');
$routes->post('/sosialisasi/store', 'Socialization::store');
$routes->get('/sosialisasi/detail/(:num)', 'Socialization::detail/$1');
$routes->get('/sosialisasi/edit/(:num)', 'Socialization::edit/$1');
$routes->post('/sosialisasi/update/(:num)', 'Socialization::update/$1');
$routes->post('/sosialisasi/delete/(:num)', 'Socialization::delete/$1');
$routes->post('/sosialisasi/sign/(:num)', 'Socialization::signSelf/$1');
$routes->post('/sosialisasi/recipient/add/(:num)', 'Socialization::addRecipient/$1');
$routes->post('/sosialisasi/recipient/stamp/(:num)/(:num)', 'Socialization::stampRecipient/$1/$2');
$routes->post('/sosialisasi/recipient/delete/(:num)/(:num)', 'Socialization::deleteRecipient/$1/$2');
$routes->post('/sosialisasi/notify-exec/(:num)', 'Socialization::notifyExecSecHead/$1');
$routes->post('/sosialisasi/confirm-exec/(:num)', 'Socialization::confirmExecSectionHead/$1');
$routes->post('/sosialisasi/save-impl/(:num)', 'Socialization::saveImplementationRecord/$1');
$routes->post('/sosialisasi/confirm/(:num)', 'Socialization::confirmSectionHead/$1');
$routes->post('/sosialisasi/return-doc/(:num)', 'Socialization::returnDocControl/$1');
$routes->get('/sosialisasi/lookup-emp', 'Socialization::lookupEmp');
$routes->get('/sosialisasi/search-emp', 'Socialization::searchEmp');
$routes->get('/sosialisasi/print/(:num)', 'Socialization::printView/$1');
$routes->get('/sosialisasi/pdf/(:num)', 'Socialization::exportPdf/$1');
$routes->get('/sosialisasi/attachment/(:num)/(:segment)', 'Socialization::attachment/$1/$2');
$routes->post('/sosialisasi/mark-viewed/(:num)', 'Socialization::markMaterialViewed/$1');

// ==========================================================
// 15. LIBUR PANJANG (LONG HOLIDAY STARTUP)
// ==========================================================
$routes->get('long-holiday/list', 'LongHoliday::list');
$routes->post('long-holiday/save', 'LongHoliday::save');
$routes->post('long-holiday/delete/(:num)', 'LongHoliday::delete/$1');

// ==========================================================
// 16. MASTER DATA: LOT LIST
// ==========================================================
$routes->get('lot/list', 'LotData::getList');
$routes->post('lot/auto-register', 'LotData::autoRegister');
