import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { readFile } from 'node:fs/promises';
import test from 'node:test';
import { resolve, extname } from 'node:path';
import { firefox } from 'playwright';

const root = resolve('.');
const origin = 'https://synthetic.invalid';
const output = '/output';
const mime = {'.js':'application/javascript', '.css':'text/css', '.png':'image/png', '.woff2':'font/woff2', '.woff':'font/woff', '.ttf':'font/ttf'};
const transparent = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', 'base64');
const manifest = JSON.parse(await readFile(output + '/manifest.json', 'utf8'));
assert.equal(process.version, 'v26.15.1');
assert.equal(manifest.version, 1);
assert.equal(manifest.cases.length, 72);
const known = new Map(manifest.cases.map(item => [item.id, item]));
assert.equal(known.size, manifest.cases.length);
for (const item of manifest.cases) {
  assert.match(item.id, /^[a-zA-Z0-9-]+$/);
  const bytes = await readFile(output + '/' + item.id + '.html');
  assert.equal(createHash('sha256').update(bytes).digest('hex'), item.sha256);
}

for (const [layout, viewport] of Object.entries({desktop:{width:1280,height:900}, mobile:{width:390,height:844}})) {
  test('Actual PHP output fragments: ' + layout, {timeout:240000}, async t => {
    const browser = await firefox.launch({headless:true});
    t.after(() => browser.close());
    const context = await browser.newContext({viewport, serviceWorkers:'block'});
    await context.routeWebSocket('**/*', socket => socket.close());
    const refused = [];
    await context.route('**/*', async route => {
      const url = new URL(route.request().url());
      if (url.origin !== origin) {
        refused.push({origin:url.origin,path:url.pathname,type:route.request().resourceType()});
        if (route.request().resourceType() === 'image') {
          return route.fulfill({contentType:'image/png',body:transparent});
        }
        return route.abort('blockedbyclient');
      }
      if (url.searchParams.has('fixture')) {
        const id = url.searchParams.get('fixture');
        assert.ok(known.has(id));
        assert.equal(url.pathname, '/' + known.get(id).path);
        return route.fulfill({contentType:'text/html',body:await readFile(output + '/' + id + '.html')});
      }
      if (url.pathname === '/avatar.png' || url.pathname === '/schedule.png') {
        return route.fulfill({contentType:'image/png',body:transparent});
      }
      const path = resolve(root, '.' + url.pathname);
      assert.ok(path.startsWith(root + '/assets/'));
      return route.fulfill({contentType:mime[extname(path)] || 'application/octet-stream',body:await readFile(path)});
    });
    const page = await context.newPage();
    let errors = [], warnings = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
      if (message.type() === 'error' || message.type() === 'warning') warnings.push(message.text());
    });
    let visits = 0, oldMarkup = 0, oldScript = 0, oldUrl = 0;
    for (const item of manifest.cases) {
      if (item.version === 'old' && item.value_kind !== 'markup') continue;
      errors = []; warnings = [];
      await page.goto(origin + '/' + item.path + '?fixture=' + item.id);
      assert.equal(await page.title(), 'Synthetic PHP output regression');
      assert.ok(await page.locator('h1').isVisible());
      assert.equal(await page.locator('vite-error-overlay,nextjs-portal,[data-nextjs-dialog]').count(), 0);
      assert.equal(new URL(page.url()).pathname, '/' + item.path);
      visits++;
      if (item.version === 'old') {
        if (item.kind === 'dialog') {
          const href = await page.locator('#tweetSchedule a[title="Your Class Schedule"]').getAttribute('href');
          assert.equal(href, 'javascript:window.__outputProbe=true', 'Old template retains an unsafe link scheme');
          oldUrl++;
        } else {
          assert.ok(await page.locator('[data-output-probe]').count() > 0, 'Old exact template creates markup from synthetic data');
          await page.waitForFunction(() => window.__outputProbe === true);
          if (item.kind === 'javascript') oldScript++; else oldMarkup++;
        }
      } else {
        assert.equal(await page.locator('[data-output-probe]').count(), 0, 'Synthetic data creates no extra element');
        assert.equal(await page.evaluate(() => window.__outputProbe), undefined, 'Synthetic text never executes');
        assert.equal(await page.locator('[onload*="__outputProbe"],[onerror*="__outputProbe"]').count(), 0);
        if (item.kind === 'menu') {
          const welcome = await page.locator('#welcome').textContent();
          assert.ok(welcome.endsWith(item.value), 'Names retain their exact displayed text');
          const avatar = page.locator('#gravatarImg');
          if (await avatar.count()) {
            assert.equal(await avatar.getAttribute('alt'), 'Gravatar image for ' + item.value);
            assert.equal(await avatar.getAttribute('src'), item.value_kind === 'normal' ? item.avatar : '#');
          }
          if (item.path === 'about.php' && item.state === 'account' && item.value_kind === 'normal') {
            await page.locator('#menuLi').click();
            assert.ok(await page.locator('#menuDropdown').isVisible());
            await page.screenshot({path:'/evidence/' + layout + '-php-output.png',fullPage:false});
            await page.keyboard.press('Escape');
            await page.locator('#menuDropdown').waitFor({state:'hidden'});
          }
        } else if (item.kind === 'javascript') {
          const values = await page.evaluate(() => ({sched:window.sched,listings:window.sListings,id:window.sID}));
          assert.equal(values.sched, item.sched);
          assert.deepEqual(JSON.parse(values.sched), {name:item.value});
          if (item.path !== 'share/index.php') {
            assert.equal(values.listings, item.listings);
            assert.deepEqual(JSON.parse(values.listings), {label:item.value});
          }
          if (item.path === 'saveschedule.php') assert.equal(values.id, item.value);
        } else if (item.kind === 'dialog') {
          const image = page.locator('#tweetSchedule a[title="Your Class Schedule"]');
          assert.equal(await image.getAttribute('href'), item.value_kind === 'normal' ? item.image : '#');
          await page.locator('#openTweet').click();
          await page.locator('#tweetModal').waitFor({state:'visible'});
          await page.waitForFunction(() => getComputedStyle(document.querySelector('#tweetModal')).opacity === '1');
          if (item.value_kind === 'markup') await image.click();
          if (item.state !== 'unauthorized') {
            const value = await page.locator('#tweetModal textarea').inputValue();
            assert.ok(value.includes(item.value));
            if (item.state === 'saved') assert.ok(value.includes(encodeURIComponent(item.value)));
            const box = await page.locator('#tweetModal textarea').boundingBox();
            assert.ok(box.x >= 0 && box.x + box.width <= viewport.width, 'Message field fits the viewport');
          }
          if (item.state === 'saved' && item.value_kind === 'normal') {
            await page.screenshot({path:'/evidence/' + layout + '-php-output-dialog.png',fullPage:false});
          }
          await page.keyboard.press('Escape');
          await page.locator('#tweetModal').waitFor({state:'hidden'});
          assert.equal(await page.evaluate(() => window.__outputProbe), undefined);
        } else {
          assert.equal(await page.locator('#token').inputValue(), item.value);
          const expected = item.path === 'reset.php' ? item.value + '.' : item.value;
          assert.equal(await page.locator('#errorMessage').textContent(), expected);
        }
        assert.deepEqual(errors, [], 'Changed-source fragment has no browser runtime error');
        assert.deepEqual(warnings, [], 'Changed-source fragment has no console warning/error');
      }
      console.log('PHP_OUTPUT_ACTION_V1 ' + JSON.stringify({
        at:new Date().toISOString(),layout,origin,path:'/' + item.path,case_id:item.id,
        action:'render-and-check',kind:item.kind,version:item.version,
        result:'passed',recording_coverage:'structured_actions_and_viewport_screenshots',
        scope:'actual_fragments_synthetic_data_no_backend'
      }));
    }
    assert.equal(visits, 54);
    assert.equal(oldMarkup, 12);
    assert.equal(oldScript, 3);
    assert.equal(oldUrl, 3);
    assert.ok(refused.every(item => item.type === 'image'), 'Only static external images are substituted without a request');
    console.log('PHP_OUTPUT_BROWSER_V1 ' + JSON.stringify({
      status:'passed',layout,visits,changed:36,oldMarkup,oldScript,oldUrl,
      external_requests_sent:0,scope:'actual view fragments; not complete server/auth/database behavior'
    }));
  });
}
