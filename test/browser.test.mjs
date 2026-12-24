import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import test from 'node:test';
import { readFile, mkdir } from 'node:fs/promises';
import { resolve, join, extname } from 'node:path';
import { firefox } from 'playwright';
const root = resolve('.'), origin = 'https://synthetic.invalid';
const mime = {'.js':'application/javascript','.css':'text/css','.png':'image/png','.svg':'image/svg+xml'};
const sample = { coursePrefix:'TEST',courseNumber:'100',courseName:'Synthetic course',callNumber:10001,lecturer:'Fixture teacher',buildingNumber:1,roomNumber:'1',meetings:{M:'0900A-1000A'} };
const scripts = names => names.map(name => '<script src="/assets/js/' + name + '"></script>').join('');
const styles = '<link rel="stylesheet" href="/assets/css/bootstrap.min.css"><link rel="stylesheet" href="/assets/css/bootstrap-controls.css"><link rel="stylesheet" href="/assets/css/bootstrap-control-states.css"><link rel="stylesheet" href="/assets/css/joyride-2.1.css">';
const clean = source => source.replace(/<\?[\s\S]*?\?>/g,'').replace(/<img\b[^>]*>/g,'');
async function fixture(kind,consumer) {
 const title = 'Synthetic schedule compatibility';
 let body, code;
 if (kind === 'canvas') {
  body = '<main><h1>Synthetic schedule</h1><canvas id="scheduleCanvas" width="780" height="750"></canvas><img id="trashcan" alt="Synthetic trash icon" width="15" height="15" src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2215%22 height=%2215%22%3E%3Crect width=%2215%22 height=%2215%22 fill=%22gray%22/%3E%3C/svg%3E"><div id="userSchedule"></div><div id="errorMessage"></div></main>';
  code = '<script>var sched=' + JSON.stringify(JSON.stringify({'10001':sample})) + ';var uga_buildings={};</script>' + scripts(['jquery-3.8.0.min.js','fabric-7.4.0.min.js','section-rectangle.js',consumer]);
 } else if (kind === 'sections') {
  body = '<main class="container" style="padding:24px"><h1>Section search results</h1><input id="courseEntry" aria-label="Course"><div id="controlCheckboxes"></div><div id="sectionsFound"></div><div id="userSchedule"></div></main>';
  code = '<script>var sched="{}";var uga_buildings={};</script>' + scripts(['jquery-3.8.0.min.js','bootstrap-5.3.9.bundle.min.js','drawings.js']);
 } else {
  const index = await readFile(join(root,'index.php'),'utf8');
  const dialogs = clean(await readFile(join(root,'includes/dialogs.inc'),'utf8'));
  const tour = index.match(/<ol id="chooseID"[\s\S]*?<\/ol>/)[0];
  const checkbox = index.match(/<input[^>]*id="Available"[^>]*>/)[0];
  const start = index.match(/function startTour\(\)[\s\S]*?\n\s*}/)[0];
  body = '<main class="container" style="padding:24px"><h1>Schedule controls</h1><button class="btn btn-default" id="fixtureMenu" type="button" data-bs-toggle="collapse" data-bs-target="#fixtureNav">Menu</button><nav id="fixtureNav" class="collapse"><a href="#loginModal" data-bs-toggle="modal" id="openLogin">Log In</a></nav><p>' + checkbox + '<label for="Available">Available sections</label></p><p id="infoMessage">Synthetic semester</p><div id="changeSemesterDiv">Semester selector</div><input id="courseEntry" aria-label="Course"><button id="manualEntry">Go</button><button id="startTour" onclick="startTour()">Tour</button>' + tour + '</main>' + dialogs;
  code = scripts(['jquery-3.8.0.min.js','bootstrap-5.3.9.bundle.min.js','jquery.joyride-2.1.js']) + '<script>' + start + ';$(function(){ $("#Available").popover(); });</script>';
 }
 return '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>' + title + '</title>' + styles + '</head><body>' + body + code + '</body></html>';
}

for (const [layout,viewport] of Object.entries({desktop:{width:1280,height:1000},mobile:{width:390,height:844}})) {
 test('Schedule browser compatibility: ' + layout,{timeout:120000},async t => {
  await mkdir('test-results',{recursive:true});
  const browser=await firefox.launch({headless:true});t.after(()=>browser.close());
  const context=await browser.newContext({viewport,serviceWorkers:'block'});
  const errors=[],warnings=[],blocked=[];
  await context.routeWebSocket('**/*', socket=>socket.close());
  await context.route('**/*',async route=>{
   const url=new URL(route.request().url());
   if (url.protocol==='data:') return route.continue();
   if (url.origin!==origin) {blocked.push(url.origin);return route.abort('blockedbyclient');}
   if(url.pathname==='/fixture') return route.fulfill({contentType:'text/html',body:await fixture(url.searchParams.get('kind'),url.searchParams.get('consumer'))});
   const file=resolve(root,'.'+url.pathname);
   if(!file.startsWith(root+'/assets/')) throw new Error('Unexpected synthetic file request');
   return route.fulfill({contentType:mime[extname(file)]||'application/octet-stream',body:await readFile(file)});
  });
  const page=await context.newPage();
  page.on('pageerror',error=>errors.push(error.message));
  page.on('console',message=>{if(message.type()==='error'||message.type()==='warning')warnings.push(message.text());});
  for (const consumer of ['coursepicker.js','share.js']) {
   await t.test(consumer+' actual initialization, rectangle data, pointer behavior and PNG',async()=>{
    await page.goto(origin+'/fixture?kind=canvas&consumer='+consumer);
    assert.equal(await page.title(),'Synthetic schedule compatibility');
    await page.waitForFunction(()=>window.ctx?.getObjects().some(object=>object.constructor.type==='sectionRectangle'));
    const rectangle=await page.evaluate(()=>{
     ctx.renderAll();const object=ctx.getObjects().find(object=>object.constructor.type==='sectionRectangle');
     return {left:object.left,top:object.top,width:object.width,height:object.height,selectable:object.selectable,data:object.toObject(),image:ctx.toDataURL({format:'png'})};
    });
    assert.equal(rectangle.data.callNumber,10001);
    assert.equal(rectangle.data.coursePrefix,'TEST');
    assert.equal(rectangle.data.originX,'left');assert.equal(rectangle.data.originY,'top');
    assert.equal(rectangle.left,130);assert.ok(rectangle.top>30);assert.equal(rectangle.height,48);
    assert.ok(rectangle.image.startsWith('data:image/png;base64,iVBOR'));
    console.log(JSON.stringify(await page.evaluate(()=>ctx.getObjects().filter(object=>daysOfWeek.includes(object.text)).map(object=>({text:object.text,font:object.fontFamily,size:object.fontSize,width:object.width,scaledWidth:object.getScaledWidth(),cell:CELL_WIDTH})))));
    assert.ok(await page.evaluate(()=>ctx.getObjects().filter(object=>daysOfWeek.includes(object.text)).every(object=>object.getScaledWidth() <= CELL_WIDTH-15)),'Day headings fit inside their columns');
    const box=await page.locator('canvas.upper-canvas').boundingBox();
    const x=box.x+rectangle.left+rectangle.width/2,y=box.y+rectangle.top+rectangle.height/2;
    await page.mouse.move(x,y);await page.mouse.down();await page.mouse.move(x+25,y+25,{steps:8});await page.mouse.up();
    const moved=await page.evaluate(()=>ctx.getObjects().find(object=>object.constructor.type==='sectionRectangle').left);
    if (consumer === 'share.js') {
     assert.equal(rectangle.selectable,false);
     assert.equal(moved,rectangle.left,'A shared schedule stays read-only after a pointer drag');
    } else assert.ok(moved>rectangle.left+10,'A real pointer drag moves the editable rectangle');
    await page.screenshot({path:'test-results/'+layout+'-'+consumer+'.png',fullPage:true});
   });
  }
  await t.test('production dialog tabs, popover, collapse and guided tour',async()=>{
   await page.goto(origin+'/fixture?kind=widgets');
   await page.locator('#fixtureMenu').click();
   await page.waitForFunction(()=>document.querySelector('#fixtureNav').classList.contains('show') && !document.querySelector('#fixtureNav').classList.contains('collapsing'));
   await page.locator('#openLogin').waitFor({state:'visible'});
   await page.locator('#openLogin').click();
   await page.waitForFunction(()=>document.activeElement?.closest('#loginModal') && getComputedStyle(document.querySelector('#loginModal')).opacity==='1');
   await page.locator('#loginModal a[href="#forgotPassword"]').click();
   await page.waitForTimeout(400);
   console.log(JSON.stringify(await page.locator('#loginModal .tab-pane').evaluateAll(nodes=>nodes.map(node=>({id:node.id,classes:node.className,parent:node.parentElement.className,display:getComputedStyle(node).display,opacity:getComputedStyle(node).opacity})))));
   await page.screenshot({path:'test-results/'+layout+'-tab-observation.png',fullPage:true});
   await page.waitForFunction(()=>document.querySelector('#forgotPassword').classList.contains('active') && document.querySelectorAll('#loginModal .tab-pane.active').length===1 && getComputedStyle(document.querySelector('#regularlogin')).display==='none');
   assert.ok(await page.locator('#forgotPassword').isVisible());
   assert.equal(await page.locator('#loginModal .tab-pane.active').count(),1);
   assert.equal(await page.locator('#regularlogin').isVisible(),false);
   await page.waitForFunction(()=>getComputedStyle(document.querySelector('#forgotPassword')).opacity==='1');
   await page.screenshot({path:'test-results/'+layout+'-dialog-tab.png',fullPage:true});
   await page.keyboard.press('Escape');
   await page.locator('#loginModal').waitFor({state:'hidden'});
   await page.locator('#Available').hover();
   await page.locator('.popover').waitFor({state:'visible'});
   await page.waitForTimeout(400);
   console.log(JSON.stringify(await page.locator('.popover').evaluateAll(nodes=>nodes.map(node=>({classes:node.className,opacity:getComputedStyle(node).opacity,display:getComputedStyle(node).display,box:node.getBoundingClientRect().toJSON()})))));
   await page.screenshot({path:'test-results/'+layout+'-popover-observation.png',fullPage:true});
   await page.waitForFunction(()=>[...document.querySelectorAll('.popover')].some(node=>getComputedStyle(node).opacity==='1'));
   const popover=await page.locator('.popover').boundingBox();
   assert.ok(popover.x >= 0 && popover.x + popover.width <= viewport.width + 1,'Popover stays inside the viewport');
   assert.ok((await page.locator('.popover').innerText()).includes('available sections'));
   await page.screenshot({path:'test-results/'+layout+'-controls.png',fullPage:true});
   await page.mouse.move(0,0);
   await page.locator('.popover').waitFor({state:'hidden'});
   await page.locator('#startTour').click();
   await page.locator('.joyride-tip-guide:visible').waitFor();
   await page.waitForFunction(()=>[...document.querySelectorAll('.joyride-tip-guide')].some(node=>getComputedStyle(node).display!=='none' && Number(getComputedStyle(node).opacity)>=0.99));
   assert.ok((await page.locator('.joyride-tip-guide:visible').innerText()).includes('guided tour'));
   await page.screenshot({path:'test-results/'+layout+'-tour.png',fullPage:true});
   await page.locator('.joyride-next-tip:visible').click();
   assert.ok((await page.locator('.joyride-tip-guide:visible').innerText()).includes('Change the default semester'));
   await page.locator('.joyride-close-tip:visible').click();
   await page.locator('.joyride-tip-guide:visible').waitFor({state:'hidden'});
   const tips = await page.locator('.joyride-tip-guide').count();
   await page.locator('#startTour').click();
   await page.locator('.joyride-tip-guide:visible').waitFor();
   assert.equal(await page.locator('.joyride-tip-guide').count(),tips,'Restart reuses the existing tour');
   await page.locator('.joyride-close-tip:visible').click();
  });
  await t.test('section headings keep course input as text and retain collapse controls',async()=>{
   await page.goto(origin+'/fixture?kind=sections');
   assert.equal(await page.title(),'Synthetic schedule compatibility');
   assert.ok(await page.locator('h1').isVisible());
   await page.waitForFunction(()=>typeof populateSections==='function' && typeof $.fn.popover==='function');
   for (const value of ['TEST 100','<svg onload="window.__sectionXss=true"></svg> & "quoted"']) {
    await page.locator('#courseEntry').fill(value);
    await page.evaluate(section=>populateSections({one:section}),{...sample,status:'Available',casTaken:1,casRequired:10});
    assert.equal(await page.locator('#sectionFoundHeader').textContent(),value+' sections:1');
    assert.equal(await page.locator('#sectionFoundHeader svg, #sectionFoundHeader script, #sectionFoundHeader img').count(),0);
    assert.notEqual(await page.evaluate(()=>window.__sectionXss),true);
    assert.equal(await page.locator('#sectionFoundHeader .badge').innerText(),'1');
    await page.locator('#collapseColumn').click();
    await page.waitForFunction(()=>!$('#sectionsFound').is(':visible'));
    assert.equal(await page.locator('#collapseColumn').getAttribute('title'),'Expand this column');
    await page.locator('#collapseColumn').click();
    await page.waitForFunction(()=>$('#sectionsFound').is(':visible') && !$('#sectionsFound').is(':animated'));
    assert.ok((await page.locator('#sectionsFound').innerText()).includes('Fixture teacher'));
    assert.equal(await page.locator('#collapseColumn').getAttribute('title'),'Collapse this column');
   }
   await page.evaluate(()=>document.fonts.ready);
   assert.equal(await page.evaluate(()=>document.fonts.check('14px "Glyphicons Halflings"')),true);
   const icon=await page.locator('#collapseColumn').boundingBox();
   assert.ok(icon && icon.width>0 && icon.height>0,'The loaded collapse icon has visible bounds');
   await page.screenshot({path:'test-results/'+layout+'-section-heading-text.png',fullPage:true});
   await page.evaluate(()=>populateSections({}));
   assert.equal(await page.locator('#sectionFoundHeader').count(),0);
   assert.equal(await page.locator('#sectionsFound').innerText(),'No sections found.');
  });
  const isKnownFontWarning=message=>message.startsWith('[JavaScript Warning: "downloadable font: glyf: Glyph bbox was incorrect; adjusting (glyph ') &&
   message.includes('(font-family: "Glyphicons Halflings" ') &&
   message.endsWith('source: '+origin+'/assets/fonts/glyphicons-halflings-regular.woff"]');
  const knownFontWarnings=warnings.filter(isKnownFontWarning);
  if (knownFontWarnings.length) {
   assert.equal(createHash('sha256').update(await readFile(join(root,'assets/fonts/glyphicons-halflings-regular.woff'))).digest('hex'),
    '63faf0af44a428f182686f0d924bb30e369a9549630c7b98a969394f58431067','The font-warning classification applies only to the reviewed unchanged asset');
   console.log(JSON.stringify({layout,known_legacy_font_bbox_warnings:knownFontWarnings.length,icon_load_and_controls:'passed'}));
  }
  assert.deepEqual(errors,[]);assert.deepEqual(warnings.filter(message=>!isKnownFontWarning(message)),[]);assert.deepEqual(blocked,[]);
 });
}
