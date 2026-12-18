const { chromium } = require(process.env.PW_MODULE || 'playwright-core');
const fs = require('fs');
const path = require('path');

const BASE = 'http://localhost:5174';
const API = 'http://localhost:8000/api';
const OUT = process.argv[2] || 'D:\\Trea\\thought\\truck\\docs\\screenshots';
const EDGE = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const PAGES = [
  { path: '/dashboard',          file: '01-dashboard.png',        name: '数据看板' },
  { path: '/orders',             file: '02-orders.png',           name: '发货单管理' },
  { path: '/quotations',         file: '03-quotations.png',       name: '报价管理' },
  { path: '/quotation-list',     file: '04-quotation-list.png',   name: '报价单列表' },
  { path: '/order-merge',        file: '05-order-merge.png',      name: '合并计费' },
  { path: '/receipt-comparison', file: '06-receipt.png',          name: '回执单对比' },
  { path: '/customers',          file: '07-customers.png',        name: '客户管理' },
  { path: '/rules',              file: '08-rules.png',            name: '报价规则' },
  { path: '/freight-rules',      file: '09-freight-rules.png',    name: '运费规则' },
  { path: '/vehicle-types',      file: '10-vehicle-types.png',    name: '车型管理' },
  { path: '/transport-cycles',   file: '11-transport-cycles.png', name: '运输周期' },
  { path: '/other-fee-rules',    file: '12-other-fee.png',        name: '其他费用规则' },
  { path: '/data-export',        file: '13-data-export.png',      name: '数据导出' },
  { path: '/system-settings',    file: '14-system-settings.png',  name: '系统设置' },
];

async function api(pathname) {
  const r = await fetch(API + pathname);
  if (!r.ok) throw new Error(pathname + ' -> ' + r.status);
  return r.json();
}

(async () => {
  fs.mkdirSync(OUT, { recursive: true });

  // 先登录拿 token，再拉真实数据（与数据库一致）
  const loginRes = await fetch(API + '/login', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ username: 'admin', password: 'admin123' }),
  });
  const login = await loginRes.json();
  const token = login.data.token;
  const auth = { Authorization: 'Bearer ' + token };

  const [qRes, cRes, vRes, fRes] = await Promise.all([
    fetch(API + '/quotations?per_page=200', { headers: auth }).then(r => r.json()),
    fetch(API + '/customers?per_page=200', { headers: auth }).then(r => r.json()),
    fetch(API + '/vehicle-types', { headers: auth }).then(r => r.json()),
    fetch(API + '/freight-rules?per_page=1000', { headers: auth }).then(r => r.json()),
  ]);
  const quotations = qRes.data?.data || qRes.data || [];
  const customers = cRes.data?.data || cRes.data || [];
  const vehicles = vRes.data || [];
  const backendRules = fRes.data?.rules?.data || [];
  console.log(`后端数据：报价单 ${quotations.length} / 客户 ${customers.length} / 车型 ${vehicles.length} / 运费规则 ${backendRules.length}`);

  // 运费规则页以 localStorage 为主数据源：按区域聚合后注入（结构与 freightRules_v3 一致）
  const vName = {};
  vehicles.forEach(v => { vName[v.id] = v.name; });
  const byRegion = new Map();
  for (const br of backendRules) {
    const key = br.region_code;
    if (!byRegion.has(key)) {
      byRegion.set(key, {
        region_codes: [br.region_code],
        region_names: [br.region_name],
        region_level: br.region_level,
        vehicle_prices: [],
        created_at: br.created_at,
        updated_at: br.updated_at,
      });
    }
    byRegion.get(key).vehicle_prices.push({
      vehicle_type_id: br.vehicle_type_id,
      vehicle_type_name: vName[br.vehicle_type_id] || '',
      pricing_type: 'tiered',
      tiered_rules: [{ min_weight: 0, max_weight: 999999, price: Number(br.price) }],
      fixed_tiered_rules: [],
      flat_price: Number(br.price),
    });
  }
  const lsFreightRules = Array.from(byRegion.values());
  console.log(`运费规则聚合为 ${lsFreightRules.length} 个区域组`);

  // 转换成看板期望的 localStorage 结构
  const lsQuotations = quotations.map(q => ({
    quotation_no: q.quotation_no,
    order_no: q.source_order_no,
    customer_name: q.customer_name,
    sales_name: q.sales_person,
    sales_person: q.sales_person,
    actual_weight: Number(q.actual_weight) || 0,
    charge_weight: Number(q.charge_weight) || 0,
    freight_amount: Number(q.freight_amount) || 0,
    other_fees_details: Array.isArray(q.other_fees) ? q.other_fees : [],
    other_fees: Array.isArray(q.other_fees) ? q.other_fees : [],
    delivery_date: q.delivery_date,
    created_at: q.created_at,
    province: q.province,
    city: q.city,
    district: q.district,
    vehicle_type_name: q.vehicle_type_name,
    total_amount: Number(q.total_amount) || 0,
    final_amount: Number(q.final_amount) || 0,
    status: q.status,
    invoice_status: q.invoice_status,
  }));

  const lsCustomers = customers.map(c => ({
    customer_name: c.customer_name,
    customer_code: c.customer_code,
    contact_person: c.contact_person,
    contact_phone: c.contact_phone,
    sales_person: c.sales_person,
    department: c.department,
    province: c.province,
    city: c.city,
    district: c.district,
    detail_address: c.detail_address,
  }));

  const browser = await chromium.launch({
    executablePath: EDGE,
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage'],
  });
  const ctx = await browser.newContext({
    viewport: { width: 1600, height: 900 },
    deviceScaleFactor: 1.5,
    locale: 'zh-CN',
  });
  const page = await ctx.newPage();

  // 登录页截图
  await page.goto(BASE + '/login', { waitUntil: 'networkidle', timeout: 60000 });
  await page.screenshot({ path: path.join(OUT, '00-login.png'), fullPage: false });
  console.log('✔ 登录页');

  // 先注入 localStorage（必须在进入页面之前，看板 onMounted 时读取）
  await page.evaluate((data) => {
    localStorage.setItem('quotations', JSON.stringify(data.quotations));
    localStorage.setItem('customers', JSON.stringify(data.customers));
    localStorage.setItem('freightRules_v3', JSON.stringify(data.freightRules));
  }, { quotations: lsQuotations, customers: lsCustomers, freightRules: lsFreightRules });

  const inputs = await page.locator('input').all();
  if (inputs.length >= 2) {
    await inputs[0].fill('admin');
    await inputs[1].fill('admin123');
  }
  const btn = page.locator('button:has-text("登"), button[type="submit"], .el-button--primary').first();
  await btn.click();
  await page.waitForTimeout(4000);
  console.log('登录后 URL:', page.url());

  for (const p of PAGES) {
    try {
      await page.goto(BASE + p.path, { waitUntil: 'networkidle', timeout: 45000 });
      await page.waitForTimeout(2200);
      await page.screenshot({ path: path.join(OUT, p.file), fullPage: false });
      console.log(`✔ ${p.name}  ${p.path}`);
    } catch (e) {
      console.log(`✘ ${p.name}  ${p.path}  → ${e.message.split('\n')[0]}`);
    }
  }

  await browser.close();
  console.log('完成，输出目录:', OUT);
})();