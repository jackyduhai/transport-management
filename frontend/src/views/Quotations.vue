<template>
  <div class="quotations-page">
    <el-card class="search-card">
      <template #header>
        <div class="card-header">
          <span>报价单管理</span>
          <el-button type="primary" @click="handleCalculate">
            <el-icon class="el-icon--left"><Coin /></el-icon>
            快速报价
          </el-button>
        </div>
      </template>

      <!-- 搜索栏 -->
      <div class="search-bar">
        <div class="search-row">
          <el-form :inline="true" class="filter-form">
            <el-form-item label="关键词">
              <el-input
                v-model="searchQuery"
                placeholder="报价单号/订单号"
                clearable
                style="width: 180px"
                @keyup.enter="handleSearch"
              >
                <template #prefix>
                  <el-icon><Search /></el-icon>
                </template>
              </el-input>
            </el-form-item>
            <el-form-item label="客户名称">
              <el-select
                v-model="customerFilter"
                placeholder="请选择客户"
                clearable
                filterable
                remote
                :remote-method="searchCustomers"
                :loading="customerLoading"
                style="width: 180px"
              >
                <el-option
                  v-for="item in customerOptions"
                  :key="item.id"
                  :label="item.customer_name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="销售">
              <el-select
                v-model="salesFilter"
                placeholder="请选择销售"
                clearable
                style="width: 140px"
              >
                <el-option
                  v-for="item in salesOptions"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="车型">
              <el-select
                v-model="vehicleTypeFilter"
                placeholder="请选择车型"
                clearable
                style="width: 150px"
              >
                <el-option
                  v-for="item in vehicleTypes"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>
          </el-form>
        </div>
        <div class="search-row">
          <el-form :inline="true" class="filter-form">
            <el-form-item label="省市区">
              <el-cascader
                v-model="regionFilter"
                :options="chinaRegionData"
                :props="{ value: 'value', label: 'label', children: 'children' }"
                placeholder="请选择省市区"
                clearable
                style="width: 220px"
              />
            </el-form-item>
            <el-form-item label="联系人">
              <el-input
                v-model="contactNameFilter"
                placeholder="联系人姓名"
                clearable
                style="width: 150px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="联系电话">
              <el-input
                v-model="contactPhoneFilter"
                placeholder="联系电话"
                clearable
                style="width: 150px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="发票状态">
              <el-select
                v-model="invoiceStatusFilter"
                placeholder="发票状态"
                clearable
                style="width: 130px"
              >
                <el-option
                  v-for="item in invoiceStatusOptions"
                  :key="item.value"
                  :label="item.label"
                  :value="item.value"
                />
              </el-select>
            </el-form-item>
          </el-form>
        </div>
        <div class="search-row date-row">
          <el-form :inline="true" class="filter-form">
            <el-form-item label="商品名称">
              <el-input
                v-model="goodsNameFilter"
                placeholder="商品名称"
                clearable
                style="width: 170px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="发货日期">
              <el-date-picker
                v-model="dateRange"
                type="daterange"
                range-separator="至"
                start-placeholder="开始日期"
                end-placeholder="结束日期"
                value-format="YYYY-MM-DD"
                style="width: 260px"
              />
            </el-form-item>
            <el-form-item class="quick-date-item">
              <div class="quick-date-btns">
                <el-button
                  v-for="option in quickDateOptions"
                  :key="option.value"
                  :type="dateRange.length === 2 && isQuickDateActive(option.value) ? 'primary' : ''"
                  @click="setDateRange(option.value)"
                >
                  {{ option.label }}
                </el-button>
              </div>
            </el-form-item>
            <el-form-item class="search-btns">
              <el-button type="primary" @click="handleSearch">
                <el-icon><Search /></el-icon>搜索
              </el-button>
              <el-button @click="resetFilters">
                <el-icon><Refresh /></el-icon>重置
              </el-button>
            </el-form-item>
          </el-form>
        </div>
      </div>

      <!-- 批量操作栏 -->
      <div class="batch-actions" v-if="selectedQuotations.length > 0">
        <span class="batch-info">已选择 {{ selectedQuotations.length }} 条记录</span>
        <el-button type="primary" size="small" @click="showBatchInvoiceDialog">
          <el-icon><Document /></el-icon>
          批量设置发票状态
        </el-button>
      </div>
    </el-card>

    <!-- 数据表格 -->
    <el-card class="table-card" shadow="never">
      <!-- 报价表格 -->
      <el-table 
        :data="quotationList" 
        v-loading="loading" 
        stripe
        @selection-change="handleSelectionChange"
      >
        <el-table-column type="selection" width="55" align="center" />
        <el-table-column label="类型" width="70" align="center">
          <template #default="{ row }">
            <el-tag v-if="!row.order_id" type="warning" size="small" effect="dark">快</el-tag>
            <el-tag v-else type="primary" size="small">普</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="发货单号" width="180">
          <template #default="{ row }">
            {{ formatOrderNo(row.order?.order_no) }}
          </template>
        </el-table-column>
        <el-table-column label="客户名称" min-width="180">
          <template #default="{ row }">
            {{ row.order?.customer?.name || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="销售" width="100">
          <template #default="{ row }">
            {{ row.sales_name || row.order?.sales_name || '-' }}
          </template>
        </el-table-column>
        <el-table-column prop="charge_weight" label="计费重量" width="100">
          <template #default="{ row }">
            {{ row.charge_weight }} kg
          </template>
        </el-table-column>
        <el-table-column prop="total_amount" label="合计金额" width="120">
          <template #default="{ row }">
            <strong style="color: #f56c6c;">¥{{ formatAmount(row.total_amount) }}</strong>
          </template>
        </el-table-column>
        <el-table-column prop="freight_amount" label="运费" width="100">
          <template #default="{ row }">
            ¥{{ formatAmount(row.freight_amount) }}
          </template>
        </el-table-column>
        <!-- 动态生成其他费用明细列 -->
        <el-table-column
          v-for="feeType in usedFeeTypesInQuotations"
          :key="feeType.id"
          :label="feeType.name"
          width="100"
        >
          <template #default="{ row }">
            {{ getFeeAmount(row, feeType.id) }}
          </template>
        </el-table-column>
        <el-table-column label="发票状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="row.invoice_status === 'invoiced' ? 'success' : 'info'" size="small">
              {{ row.invoice_status === 'invoiced' ? '已开票' : '未开票' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="开票时间" width="120" align="center">
          <template #default="{ row }">
            <span v-if="row.invoice_date && row.invoice_status === 'invoiced'">
              {{ formatDate(row.invoice_date) }}
            </span>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column label="发货时间" width="120">
          <template #default="{ row }">
            {{ formatDate(row.delivery_date) || formatDate(row.order?.delivery_date) || formatDate(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="220" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleView(row)">
              查看
            </el-button>
            <!-- 快速报价（没有关联发货单）显示编辑按钮 -->
            <el-button 
              v-if="!row.order_id" 
              type="warning" 
              link 
              @click="handleEdit(row)"
            >
              编辑
            </el-button>
            <el-button type="success" link @click="handleExport(row)">
              导出
            </el-button>
            <el-button type="danger" link @click="handleDelete(row)">
              删除
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <!-- 分页 -->
      <div class="pagination">
        <el-pagination
          v-model:current-page="currentPage"
          v-model:page-size="pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="total"
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>

    <!-- 快速报价对话框 -->
    <el-dialog
      v-model="dialogVisible"
      title="快速报价"
      width="900px"
      destroy-on-close
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="formRules"
        label-width="120px"
      >
        <!-- 基本信息区域 -->
        <div class="form-section">
          <div class="section-title">基本信息</div>
          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="客户" prop="customer_id">
                <el-select
                  v-model="form.customer_id"
                  placeholder="请输入客户名称搜索"
                  style="width: 100%"
                  filterable
                  remote
                  :remote-method="searchCustomers"
                  :loading="customerLoading"
                  @change="handleCustomerChange"
                >
                  <el-option
                    v-for="item in customerOptions"
                    :key="item.id"
                    :label="item.customer_name"
                    :value="item.id"
                  >
                    <div class="customer-option">
                      <span class="customer-name">{{ item.customer_name }}</span>
                      <span class="customer-contact" v-if="item.contact_person">{{ item.contact_person }}</span>
                    </div>
                  </el-option>
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="销售人员">
                <el-input v-model="form.sales_person" placeholder="自动填充" disabled />
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="联系人">
                <el-input v-model="form.contact_name" placeholder="自动填充" disabled />
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="联系电话">
                <el-input v-model="form.contact_phone" placeholder="自动填充" disabled />
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="目的地" prop="region">
                <ChinaRegionSelect
                  v-model="regionData"
                  @change="handleRegionChange"
                />
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="详细地址">
                <el-input v-model="form.detail_address" placeholder="请输入详细地址" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="发货单号">
                <el-input v-model="form.order_no" placeholder="请输入发货单号" />
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="订单号">
                <el-input v-model="form.source_order_no" placeholder="请输入订单号" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="发货时间">
                <el-date-picker
                  v-model="form.delivery_date"
                  type="date"
                  placeholder="选择发货日期"
                  style="width: 100%"
                  value-format="YYYY-MM-DD"
                />
              </el-form-item>
            </el-col>
          </el-row>
        </div>

        <!-- 车型选择区域 -->
        <div class="form-section">
          <div class="section-title">车型选择</div>
          <el-form-item label="车型" prop="vehicle_type_id">
            <el-select v-model="form.vehicle_type_id" placeholder="请选择车型" style="width: 100%">
              <el-option
                v-for="vehicle in vehicleTypes"
                :key="vehicle.id"
                :label="vehicle.name"
                :value="vehicle.id"
              />
            </el-select>
          </el-form-item>
        </div>

        <!-- 货物信息区域 -->
        <div class="form-section">
          <div class="section-title">
            货物信息
            <el-button type="primary" link size="small" @click="addGoodsItem" style="margin-left: 10px;">
              <el-icon><Plus /></el-icon>添加产品
            </el-button>
          </div>
          
          <!-- 产品表格 -->
          <el-table
            :data="form.goods_items"
            border
            stripe
            :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266' }"
            :cell-style="{ padding: '8px 4px' }"
            class="goods-items-table"
            v-if="form.goods_items && form.goods_items.length > 0"
          >
            <el-table-column type="index" label="序号" width="50" align="center" />
            <el-table-column label="货物名称" min-width="120">
              <template #default="{ $index }">
                <el-input v-model="form.goods_items[$index].name" placeholder="货物名称" />
              </template>
            </el-table-column>
            <el-table-column label="数量" width="80" align="center">
              <template #default="{ row }">
                <div class="auto-calc-field">
                  {{ (row.quantity || 0).toFixed(0) }}
                </div>
              </template>
            </el-table-column>
            <el-table-column label="单位" width="100" align="center">
              <template #default="{ $index }">
                <el-select
                  v-model="form.goods_items[$index].unit"
                  placeholder="单位"
                  style="width: 100%"
                  size="small"
                  filterable
                  allow-create
                  default-first-option
                >
                  <el-option-group
                    v-for="category in unitCategories"
                    :key="category.code"
                    :label="category.name"
                  >
                    <el-option
                      v-for="unit in category.units"
                      :key="unit.code"
                      :label="unit.name"
                      :value="unit.code"
                    />
                  </el-option-group>
                </el-select>
              </template>
            </el-table-column>
            <el-table-column label="件数" width="80" align="center">
              <template #default="{ $index }">
                <el-input-number
                  v-model="form.goods_items[$index].pieces"
                  :min="1"
                  :precision="0"
                  :controls="false"
                  style="width: 100%"
                  @change="calculateGoodsItemTotal($index)"
                />
              </template>
            </el-table-column>
            <el-table-column label="单重(kg)" width="100" align="center">
              <template #default="{ $index }">
                <el-input-number
                  v-model="form.goods_items[$index].unit_weight"
                  :min="0"
                  :precision="2"
                  :controls="false"
                  style="width: 100%"
                  @change="calculateGoodsItemTotal($index)"
                />
              </template>
            </el-table-column>
            <el-table-column label="小计(kg)" width="90" align="center">
              <template #default="{ row }">
                {{ row.total_weight ? row.total_weight.toFixed(2) : '0.00' }}
              </template>
            </el-table-column>
            <el-table-column label="操作" width="60" align="center" fixed="right">
              <template #default="{ $index }">
                <el-button type="danger" link size="small" @click="removeGoodsItem($index)" :disabled="form.goods_items.length <= 1">
                  <el-icon><Delete /></el-icon>
                </el-button>
              </template>
            </el-table-column>
          </el-table>
          
          <!-- 总重量显示 -->
          <div class="total-weight-display" v-if="form.goods_items && form.goods_items.length > 0">
            <div class="total-weight-info">
              <span class="label">总重量:</span>
              <span class="value">{{ calculateTotalWeight().toFixed(2) }} kg</span>
              <span class="label" style="margin-left: 20px;">总件数:</span>
              <span class="value">{{ calculateTotalQuantity() }} 件</span>
            </div>
          </div>
        </div>

        <!-- 费用信息区域 -->
        <div class="form-section">
          <div class="section-title">
            其它费用
            <el-button type="primary" link size="small" @click="addOtherFee" style="margin-left: 10px;">
              <el-icon><Plus /></el-icon>添加费用
            </el-button>
          </div>

          <!-- 动态其它费用列表 -->
          <div v-if="form.other_fees && form.other_fees.length > 0" class="other-fees-list">
            <div v-for="(fee, index) in form.other_fees" :key="index" class="other-fee-item">
              <el-row :gutter="10" align="middle">
                <el-col :span="7">
                  <el-select 
                    v-model="fee.fee_rule_key" 
                    placeholder="选择费用类型" 
                    style="width: 100%"
                    @change="(val) => handleQuickQuoteFeeChange(index, val)"
                  >
                    <el-option
                      v-for="option in feeRuleOptions"
                      :key="option.key"
                      :label="option.label"
                      :value="option.key"
                    />
                  </el-select>
                </el-col>
                <el-col :span="5">
                  <el-input-number v-model="fee.unit_price" :min="0" :precision="2" placeholder="单价" style="width: 100%" disabled />
                </el-col>
                <el-col :span="4">
                  <el-input-number v-model="fee.quantity" :min="1" :precision="0" placeholder="数量" style="width: 100%" @change="calculateQuickQuoteFeeAmount(index)" />
                </el-col>
                <el-col :span="5">
                  <el-input-number v-model="fee.amount" :min="0" :precision="2" placeholder="金额" style="width: 100%" disabled />
                </el-col>
                <el-col :span="3">
                  <el-button type="danger" link @click="removeOtherFee(index)">
                    <el-icon><Delete /></el-icon>
                  </el-button>
                </el-col>
              </el-row>
            </div>
          </div>
        </div>

        <el-form-item label="备注">
          <el-input v-model="form.remark" type="textarea" rows="2" placeholder="备注信息" />
        </el-form-item>

        <!-- 计算结果 -->
        <el-card v-if="calculationResult" class="result-card">
          <template #header>
            <div class="result-header">
              <span>计算结果</span>
              <el-tag :type="calculationResult.is_default_calculation ? 'warning' : 'success'">
                {{ calculationResult.rule_name }}
              </el-tag>
            </div>
          </template>
          
          <!-- 基础计算结果 -->
          <el-descriptions :column="2" border>
            <el-descriptions-item label="实际重量">{{ calculationResult.actual_weight }} kg</el-descriptions-item>
            <el-descriptions-item label="计费重量">{{ calculationResult.charge_weight }} kg</el-descriptions-item>
            <el-descriptions-item label="运费">¥{{ formatAmount(calculationResult.freight_amount) }}</el-descriptions-item>
            <el-descriptions-item label="其它费用">¥{{ formatAmount(calculationResult.other_fees_total) }}</el-descriptions-item>
            <el-descriptions-item label="运输周期">
              <span v-if="calculationResult.transport_cycle_days">
                {{ calculationResult.transport_cycle_days }} 天
                <el-tag v-if="!calculationResult.has_transport_cycle_config" type="warning" size="small">默认</el-tag>
              </span>
              <span v-else style="color: #909399;">未配置</span>
            </el-descriptions-item>
            <el-descriptions-item label="预计到达">
              <span v-if="calculationResult.estimated_arrival_date" style="color: #67c23a; font-weight: 500;">
                {{ calculationResult.estimated_arrival_date }}
              </span>
              <span v-else style="color: #909399;">-</span>
            </el-descriptions-item>
            <el-descriptions-item label="合计金额" :span="2">
              <strong style="color: #f56c6c; font-size: 18px;">¥{{ formatAmount(calculationResult.total_amount) }}</strong>
            </el-descriptions-item>
          </el-descriptions>
          
          <!-- 运费计算详情 -->
          <div v-if="calculationResult.freight_detail" class="calculation-detail-section">
            <div class="detail-title">
              <el-icon><InfoFilled /></el-icon>
              <span>运费计算详情</span>
            </div>
            
            <!-- 应用的规则 -->
            <div class="detail-item">
              <span class="detail-label">应用规则：</span>
              <span class="detail-value">{{ calculationResult.freight_detail.config_name }}</span>
            </div>
            
            <!-- 计费类型 -->
            <div class="detail-item">
              <span class="detail-label">计费类型：</span>
              <el-tag size="small">{{ getPricingTypeLabel(calculationResult.freight_detail.pricing_type) }}</el-tag>
            </div>
            
            <!-- 阶梯信息（如果是阶梯计费） -->
            <div v-if="calculationResult.freight_detail.tier" class="detail-item">
              <span class="detail-label">匹配阶梯：</span>
              <span class="detail-value">
                {{ calculationResult.freight_detail.tier.min }} - {{ calculationResult.freight_detail.tier.max || '∞' }} kg，
                单价 ¥{{ calculationResult.freight_detail.tier.price }}/kg
              </span>
            </div>
            
            <!-- 计算过程 -->
            <div v-if="calculationResult.freight_detail.steps && calculationResult.freight_detail.steps.length > 0" class="calculation-steps">
              <div class="steps-title">计算过程：</div>
              <div class="steps-list">
                <div 
                  v-for="(step, index) in calculationResult.freight_detail.steps" 
                  :key="index"
                  class="step-item"
                  :class="{ 'highlight': step.isHighlight }"
                >
                  <div class="step-number">{{ index + 1 }}</div>
                  <div class="step-content">
                    <div class="step-title">{{ step.title }}</div>
                    <div v-if="step.formula" class="step-formula">{{ step.formula }}</div>
                    <div v-if="step.result" class="step-result">{{ step.result }}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- 其它费用详情 -->
          <div v-if="calculationResult.other_fees_details && calculationResult.other_fees_details.length > 0" class="calculation-detail-section">
            <div class="detail-title">
              <el-icon><Money /></el-icon>
              <span>其它费用明细</span>
            </div>
            <el-table :data="calculationResult.other_fees_details" size="small" border>
              <el-table-column prop="name" label="费用类型" min-width="150" />
              <el-table-column prop="amount" label="金额" width="120" align="right">
                <template #default="{ row }">
                  ¥{{ formatAmount(row.amount) }}
                </template>
              </el-table-column>
            </el-table>
          </div>
          
          <!-- 默认计算提示 -->
          <div v-if="calculationResult.is_default_calculation" class="default-calculation-notice">
            <el-alert
              title="使用默认运费计算"
              type="warning"
              :closable="false"
              description="未找到匹配的运费规则，使用系统默认计算方式。建议检查运费规则配置或联系管理员。"
              show-icon
            />
          </div>
        </el-card>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleCalculateFreight">计算费用</el-button>
        <el-button type="success" @click="handleSave">保存报价</el-button>
      </template>
    </el-dialog>

    <!-- 查看报价详情对话框 -->
    <el-dialog
      v-model="viewDialogVisible"
      title="报价详情"
      width="700px"
      destroy-on-close
    >
      <!-- 基本信息 -->
      <div class="info-section" v-if="currentQuotation">
        <div class="section-title">基本信息</div>
        <div class="info-grid">
          <div class="info-row">
            <span class="info-label">发货单号：</span>
            <span class="info-value">{{ formatOrderNo(currentQuotation.order?.order_no) }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">客户名称：</span>
            <span class="info-value">{{ currentQuotation.customer_name || '-' }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">销售人员：</span>
            <span class="info-value">{{ currentQuotation.sales_name || currentQuotation.order?.sales_name || '-' }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">发货日期：</span>
            <span class="info-value">{{ currentQuotation.delivery_date || formatDate(currentQuotation.created_at) }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">订单号：</span>
            <span class="info-value">{{ currentQuotation.source_order_no || currentQuotation.order?.source_order_no || '-' }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">联系人：</span>
            <span class="info-value">{{ currentQuotation.contact_name || currentQuotation.order?.contact_name || '-' }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">联系电话：</span>
            <span class="info-value">{{ currentQuotation.contact_phone || currentQuotation.order?.contact_phone || '-' }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">创建时间：</span>
            <span class="info-value">{{ formatDateTime(currentQuotation.created_at) }}</span>
          </div>
          <div class="info-row">
            <span class="info-label">运输周期：</span>
            <span class="info-value">
              <span v-if="currentQuotation.transport_cycle_days">
                {{ currentQuotation.transport_cycle_days }} 天
              </span>
              <span v-else style="color: #909399;">未配置</span>
            </span>
          </div>
          <div class="info-row">
            <span class="info-label">预计到达：</span>
            <span class="info-value" :style="currentQuotation.estimated_arrival_date ? 'color: #67c23a; font-weight: 500;' : ''">
              {{ currentQuotation.estimated_arrival_date || '-' }}
            </span>
          </div>
        </div>
      </div>

      <!-- 运费明细 -->
      <div class="fee-section">
        <div class="fee-title">运费</div>
        <table class="fee-table">
          <thead>
            <tr>
              <th width="60">序号</th>
              <th width="120">费用单价</th>
              <th width="120">计费重量</th>
              <th width="120">费用合计</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>1</td>
              <td>
                <span v-if="currentQuotation.charge_weight > 0">
                  {{ formatAmount(currentQuotation.freight_amount / currentQuotation.charge_weight) }}
                </span>
                <span v-else>0.00</span>
              </td>
              <td>{{ formatAmount(currentQuotation.charge_weight) }}</td>
              <td class="amount-cell">¥{{ formatAmount(currentQuotation.freight_amount) }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- 其它费用明细 -->
      <div class="fee-section" v-if="currentQuotation?.other_fees_details && currentQuotation.other_fees_details.length > 0">
        <div class="fee-title">其它费用</div>
        <table class="fee-table">
          <thead>
            <tr>
              <th width="60">序号</th>
              <th>费用名称</th>
              <th width="100">单价</th>
              <th width="80">数量</th>
              <th width="120">费用价格</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(fee, index) in currentQuotation.other_fees_details" :key="fee.id">
              <td>{{ index + 1 }}</td>
              <td>{{ getFeeNameFromRules(fee.fee_rule_id) }}</td>
              <td>{{ formatAmount(fee.unit_price) }}</td>
              <td>{{ formatAmount(fee.quantity) }}</td>
              <td class="amount-cell">¥{{ formatAmount(fee.amount) }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- 合计金额 -->
      <div class="total-section">
        <span class="total-label">合计金额：</span>
        <span class="total-value">¥{{ formatAmount(currentQuotation.total_amount) }}</span>
      </div>
      <!-- 版本历史 -->
      <div class="version-section" v-if="quotationHistory.length > 0">
        <div class="section-title">
          版本历史
          <el-radio-group v-model="historySort" size="small" class="sort-toggle">
            <el-radio-button label="desc">倒序</el-radio-button>
            <el-radio-button label="asc">正序</el-radio-button>
          </el-radio-group>
        </div>
        <el-timeline>
          <el-timeline-item
            v-for="(history, index) in sortedHistory"
            :key="history.id"
            :type="getHistoryType(history.operation_type)"
            :timestamp="formatDateTime(history.operated_at)"
          >
            <div class="history-item">
              <div class="history-header">
                <span class="version-tag">版本 {{ history.version }}</span>
                <span class="operation-type">{{ getOperationText(history.operation_type) }}</span>
                <span class="operator">{{ history.operator?.name || history.operator?.username || '系统' }}</span>
              </div>
              <div class="history-remark" v-if="history.remark">{{ history.remark }}</div>
              <div class="history-diff" v-if="history.diff_data && Object.keys(history.diff_data).length > 0">
                <div class="diff-title">变更内容：</div>
                <div class="diff-list">
                  <div v-for="(diff, field) in history.diff_data" :key="field" class="diff-item">
                    <span class="diff-field">{{ getFieldLabel(field) }}:</span>
                    <span class="diff-old">{{ formatDiffValue(diff.old) }}</span>
                    <el-icon class="diff-arrow"><ArrowRight /></el-icon>
                    <span class="diff-new">{{ formatDiffValue(diff.new) }}</span>
                  </div>
                </div>
              </div>
              <div class="history-actions">
                <el-button 
                  type="primary" 
                  link 
                  size="small"
                  @click="viewHistoryVersion(history)"
                >
                  查看此版本
                </el-button>
                <el-button 
                  v-if="index < sortedHistory.length - 1"
                  type="info" 
                  link 
                  size="small"
                  @click="compareVersions(history, sortedHistory[index + 1])"
                >
                  对比上一版本
                </el-button>
              </div>
            </div>
          </el-timeline-item>
        </el-timeline>
      </div>

      <template #footer>
        <el-button @click="viewDialogVisible = false">关闭</el-button>
        <el-button type="primary" @click="showHistoryDialog" v-if="currentQuotation?.version > 1">
          查看版本历史 ({{ currentQuotation?.version }}个版本)
        </el-button>
      </template>
    </el-dialog>

    <!-- 版本历史详情对话框 -->
    <el-dialog
      v-model="historyDialogVisible"
      title="版本历史详情"
      width="900px"
      destroy-on-close
    >
      <div class="history-detail-container">
        <el-table :data="sortedHistory" border style="width: 100%">
          <el-table-column prop="version" label="版本" width="80" align="center" />
          <el-table-column prop="operation_type" label="操作类型" width="100">
            <template #default="{ row }">
              <el-tag :type="getHistoryType(row.operation_type)" size="small">
                {{ getOperationText(row.operation_type) }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="operated_at" label="操作时间" width="160">
            <template #default="{ row }">
              {{ formatDateTime(row.operated_at) }}
            </template>
          </el-table-column>
          <el-table-column prop="operator" label="操作人" width="120">
            <template #default="{ row }">
              {{ row.operator?.name || row.operator?.username || '系统' }}
            </template>
          </el-table-column>
          <el-table-column prop="remark" label="备注" min-width="150" show-overflow-tooltip />
          <el-table-column label="操作" width="200" fixed="right">
            <template #default="{ row, $index }">
              <el-button type="primary" link size="small" @click="viewHistoryVersion(row)">
                查看
              </el-button>
              <el-button 
                v-if="$index < sortedHistory.length - 1"
                type="info" 
                link 
                size="small"
                @click="compareVersions(row, sortedHistory[$index + 1])"
              >
                对比
              </el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>
      <template #footer>
        <el-button @click="historyDialogVisible = false">关闭</el-button>
      </template>
    </el-dialog>

    <!-- 版本对比对话框 -->
    <el-dialog
      v-model="compareDialogVisible"
      title="版本对比"
      width="1000px"
      destroy-on-close
    >
      <div class="compare-container" v-if="compareData">
        <div class="compare-header">
          <div class="compare-version">
            <div class="version-title">版本 {{ compareData.oldVersion.version }}</div>
            <div class="version-time">{{ formatDateTime(compareData.oldVersion.operated_at) }}</div>
          </div>
          <el-icon class="compare-arrow"><Right /></el-icon>
          <div class="compare-version">
            <div class="version-title">版本 {{ compareData.newVersion.version }}</div>
            <div class="version-time">{{ formatDateTime(compareData.newVersion.operated_at) }}</div>
          </div>
        </div>
        <el-divider />
        <div class="compare-content">
          <div class="compare-section">
            <div class="section-title">运费对比</div>
            <el-descriptions :column="2" border>
              <el-descriptions-item label="计费重量">
                <span :class="{ 'diff-highlight': compareData.diffs.charge_weight }">
                  {{ formatAmount(compareData.oldVersion.operation_data?.order?.charge_weight || compareData.oldVersion.operation_data?.charge_weight) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="计费重量">
                <span :class="{ 'diff-highlight': compareData.diffs.charge_weight }">
                  {{ formatAmount(compareData.newVersion.operation_data?.order?.charge_weight || compareData.newVersion.operation_data?.charge_weight) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="运费金额">
                <span :class="{ 'diff-highlight': compareData.diffs.freight_amount }">
                  {{ formatAmount(compareData.oldVersion.operation_data?.order?.freight_amount || compareData.oldVersion.operation_data?.freight_amount) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="运费金额">
                <span :class="{ 'diff-highlight': compareData.diffs.freight_amount }">
                  {{ formatAmount(compareData.newVersion.operation_data?.order?.freight_amount || compareData.newVersion.operation_data?.freight_amount) }}
                </span>
              </el-descriptions-item>
            </el-descriptions>
          </div>
          <div class="compare-section" v-if="compareData.diffs.other_fees">
            <div class="section-title">其它费用对比</div>
            <el-table :data="compareOtherFees" border style="width: 100%">
              <el-table-column prop="field" label="费用项" width="150" />
              <el-table-column prop="oldValue" label="旧版本">
                <template #default="{ row }">
                  <span :class="{ 'diff-highlight': row.changed }">{{ row.oldValue }}</span>
                </template>
              </el-table-column>
              <el-table-column prop="newValue" label="新版本">
                <template #default="{ row }">
                  <span :class="{ 'diff-highlight': row.changed }">{{ row.newValue }}</span>
                </template>
              </el-table-column>
            </el-table>
          </div>
          <div class="compare-section">
            <div class="section-title">金额汇总对比</div>
            <el-descriptions :column="2" border>
              <el-descriptions-item label="其它费用合计">
                <span :class="{ 'diff-highlight': compareData.diffs.other_fees_total }">
                  {{ formatAmount(compareData.oldVersion.operation_data?.other_fees_total) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="其它费用合计">
                <span :class="{ 'diff-highlight': compareData.diffs.other_fees_total }">
                  {{ formatAmount(compareData.newVersion.operation_data?.other_fees_total) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="优惠金额">
                <span :class="{ 'diff-highlight': compareData.diffs.discount_amount }">
                  {{ formatAmount(compareData.oldVersion.operation_data?.discount_amount) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="优惠金额">
                <span :class="{ 'diff-highlight': compareData.diffs.discount_amount }">
                  {{ formatAmount(compareData.newVersion.operation_data?.discount_amount) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="合计金额">
                <span :class="{ 'diff-highlight': compareData.diffs.total_amount }">
                  {{ formatAmount(compareData.oldVersion.operation_data?.total_amount) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="合计金额">
                <span :class="{ 'diff-highlight': compareData.diffs.total_amount }">
                  {{ formatAmount(compareData.newVersion.operation_data?.total_amount) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="最终金额">
                <span :class="{ 'diff-highlight': compareData.diffs.final_amount }">
                  {{ formatAmount(compareData.oldVersion.operation_data?.final_amount) }}
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="最终金额">
                <span :class="{ 'diff-highlight': compareData.diffs.final_amount }">
                  {{ formatAmount(compareData.newVersion.operation_data?.final_amount) }}
                </span>
              </el-descriptions-item>
            </el-descriptions>
          </div>
        </div>
      </div>
      <template #footer>
        <el-button @click="compareDialogVisible = false">关闭</el-button>
      </template>
    </el-dialog>

    <!-- 批量设置发票状态对话框 -->
    <el-dialog
      v-model="batchInvoiceDialogVisible"
      title="批量设置发票状态"
      width="500px"
      destroy-on-close
    >
      <el-form :model="batchInvoiceForm" label-width="100px">
        <el-form-item label="发票状态">
          <el-radio-group v-model="batchInvoiceForm.invoice_status">
            <el-radio label="invoiced">已开票</el-radio>
            <el-radio label="uninvoiced">未开票</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="开具时间" v-if="batchInvoiceForm.invoice_status === 'invoiced'">
          <el-date-picker
            v-model="batchInvoiceForm.invoice_date"
            type="date"
            placeholder="选择开具日期"
            style="width: 100%"
            value-format="YYYY-MM-DD"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="batchInvoiceDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleBatchInvoiceSubmit">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, onActivated, computed, watch, nextTick } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Coin, Search, Delete, Plus, ArrowRight, Right, Document, InfoFilled, Money } from '@element-plus/icons-vue'
import ChinaRegionSelect from '../components/ChinaRegionSelect.vue'
import { regionData as chinaRegionData, codeToText } from 'element-china-area-data'
import { calculateFreight, calculateFreightWithDetail } from '../composables/usePricingCalculator.js'
import {
  getTransportCycleInfo,
  getTransportCycleDays,
  calculateEstimatedArrivalDate
} from '../composables/useTransportCycles.js'
import { getVehicleTypesFromStorage } from '../composables/useVehicleTypes.js'
import { getUnitsFromStorage } from '../composables/useUnits.js'
import {
  getQuotations,
  createQuotation,
  updateQuotation,
  deleteQuotation,
  batchInvoiceQuotation
} from '../composables/useQuotations.js'
import axios from 'axios'
import { formatOrderNo } from '../utils/orderNo.js'

const loading = ref(false)
const searchQuery = ref('')
const customerFilter = ref('')
const salesFilter = ref('')
const vehicleTypeFilter = ref('')
const dateRange = ref([])
const quickDateOptions = [
  { label: '本月', value: 'month' },
  { label: '本季度', value: 'quarter' },
  { label: '半年', value: 'half-year' },
  { label: '本年', value: 'year' }
]
const regionFilter = ref([])
const contactNameFilter = ref('')
const contactPhoneFilter = ref('')
const goodsNameFilter = ref('')
const invoiceStatusFilter = ref('')
const invoiceStatusOptions = [
  { label: '已开票', value: 'invoiced' },
  { label: '未开票', value: 'uninvoiced' }
]
const quotationList = ref([])
const currentPage = ref(1)
const pageSize = ref(20)
const total = ref(0)

// 客户选项
const customerOptions = ref([])
const customerLoading = ref(false)

// 销售选项
const salesOptions = ref([])

const dialogVisible = ref(false)
const viewDialogVisible = ref(false)
const currentQuotation = ref(null)

// 运费数据（用于表格显示）
const freightData = computed(() => {
  if (!currentQuotation.value) return []
  return [{
    unit_price: currentQuotation.value.charge_weight > 0 
      ? currentQuotation.value.freight_amount / currentQuotation.value.charge_weight 
      : 0,
    charge_weight: currentQuotation.value.charge_weight,
    amount: currentQuotation.value.freight_amount
  }]
})
const formRef = ref()
const form = reactive({
  customer_id: '',
  customer_name: '',
  sales_person: '',
  contact_name: '',
  contact_phone: '',
  province: '',
  provinceCode: '',
  city: '',
  cityCode: '',
  district: '',
  districtCode: '',
  detail_address: '',
  order_no: '',
  source_order_no: '',
  delivery_date: '',
  weight: 0,
  pieces: 1,
  vehicle_type_id: '',
  goods_name: '',
  goods_items: [
    {
      name: '',
      unit: '件',
      quantity: 1,
      pieces: 1,
      unit_weight: 0,
      total_weight: 0
    }
  ],
  other_fees: [],
  remark: ''
})

// 所有客户数据（用于搜索）
const allCustomers = ref([])

// 车型列表
const vehicleTypes = ref([])

// 单位分类（从系统设置获取，用于分组显示）
const unitCategories = computed(() => {
  const units = getUnitsFromStorage()
  const categories = []
  
  if (units.per_quantity && units.per_quantity.length > 0) {
    categories.push({
      code: 'per_quantity',
      name: '数量单位',
      units: units.per_quantity
    })
  }
  if (units.per_weight && units.per_weight.length > 0) {
    categories.push({
      code: 'per_weight',
      name: '重量单位',
      units: units.per_weight
    })
  }
  if (units.per_time && units.per_time.length > 0) {
    categories.push({
      code: 'per_time',
      name: '次数单位',
      units: units.per_time
    })
  }
  if (units.per_batch && units.per_batch.length > 0) {
    categories.push({
      code: 'per_batch',
      name: '批次单位',
      units: units.per_batch
    })
  }
  
  return categories
})

// 单位列表（从系统设置获取，平铺显示）
const availableUnits = computed(() => {
  const units = getUnitsFromStorage()
  const allUnits = []
  // 合并所有类型的单位
  Object.values(units).forEach(typeUnits => {
    if (Array.isArray(typeUnits)) {
      allUnits.push(...typeUnits)
    }
  })
  // 去重
  const uniqueUnits = []
  const seen = new Set()
  allUnits.forEach(unit => {
    if (!seen.has(unit.code)) {
      seen.add(unit.code)
      uniqueUnits.push(unit)
    }
  })
  return uniqueUnits
})

// 其它费用规则（旧版本，兼容用）
const otherFeeRules = ref([])

// 其它费用规则 V2 版本
const otherFeeRulesV2 = ref([])

// 从所有报价单中收集实际使用的费用类型（用于表格动态列）
const usedFeeTypesInQuotations = computed(() => {
  const feeTypes = new Map()
  
  quotationList.value.forEach(quotation => {
    const otherFees = quotation.other_fees_details || quotation.other_fees || []
    otherFees.forEach(fee => {
      // 优先使用 fee_type_id
      let feeTypeId = fee.fee_type_id
      let feeName = fee.fee_type_name || fee.fee_name
      
      // 如果没有 fee_type_id，从 fee_rule_id 提取
      if (!feeTypeId && fee.fee_rule_id) {
        // fee_rule_id 格式可能是 FEE_001_0，提取 FEE_001 作为 fee_type_id
        const parts = fee.fee_rule_id.split('_')
        if (parts.length >= 2 && parts[0] === 'FEE') {
          feeTypeId = parts[0] + '_' + parts[1]
        } else {
          feeTypeId = fee.fee_rule_id
        }
      }
      
      // 如果没有名称，尝试从规则中获取
      if (!feeName && feeTypeId) {
        feeName = getFeeNameFromRules(feeTypeId)
      }
      
      if (feeTypeId && feeName) {
        feeTypes.set(feeTypeId, { id: feeTypeId, name: feeName })
      }
    })
  })
  
  // 如果没有从数据中找到费用类型，从规则中获取
  if (feeTypes.size === 0 && otherFeeRulesV2.value.length > 0) {
    otherFeeRulesV2.value.forEach(rule => {
      // 只使用 fee_type_id 和 fee_type_name，不区分区域配置
      if (rule.fee_type_id && rule.fee_type_name) {
        feeTypes.set(rule.fee_type_id, { 
          id: rule.fee_type_id, 
          name: rule.fee_type_name 
        })
      }
    })
  }
  
  return Array.from(feeTypes.values())
})

// 生成费用规则选项列表（费用类型—区域配置）
const feeRuleOptions = computed(() => {
  const options = []
  otherFeeRulesV2.value.forEach(rule => {
    if (rule.region_configs && rule.region_configs.length > 0) {
      rule.region_configs.forEach((config, idx) => {
        // 优先使用区域配置的自定义名称（name字段）
        const regionText = config.name || `区域配置 ${idx + 1}`
        // 生成显示标签：费用类型—区域配置
        const label = `${rule.fee_type_name}—${regionText}`
        options.push({
          key: `${rule.fee_type_id}_${idx}`,
          label: label,
          fee_type_id: rule.fee_type_id,
          fee_type_name: rule.fee_type_name,
          region_config_index: idx,
          region_config: config
        })
      })
    }
  })
  return options
})

// 从 LocalStorage 获取客户数据
const getCustomersFromStorage = () => {
  try {
    const stored = localStorage.getItem('customers')
    if (stored) {
      return JSON.parse(stored)
    }
  } catch (error) {
    console.error('读取客户数据失败:', error)
  }
  return []
}

// 从 LocalStorage 获取其它费用规则（只使用V2版本）
const getOtherFeeRulesFromStorage = () => {
  try {
    const stored = localStorage.getItem('otherFeeRules_v2')
    if (stored) {
      return JSON.parse(stored)
    }
  } catch (error) {
    console.error('读取费用规则失败:', error)
  }
  return []
}

// 从 LocalStorage 获取其它费用规则 V2 版本（兼容旧代码调用）
const getOtherFeeRulesV2FromStorage = () => {
  return getOtherFeeRulesFromStorage()
}

// 搜索客户
const searchCustomers = (query) => {
  if (!query) {
    customerOptions.value = allCustomers.value.slice(0, 50)
    return
  }
  customerLoading.value = true
  setTimeout(() => {
    const keyword = query.toLowerCase()
    customerOptions.value = allCustomers.value.filter(customer =>
      customer.customer_name?.toLowerCase().includes(keyword) ||
      customer.contact_person?.toLowerCase().includes(keyword) ||
      customer.contact_phone?.includes(keyword)
    )
    customerLoading.value = false
  }, 200)
}

// 客户选择变化 - 同步客户地址信息
const handleCustomerChange = (customerId) => {
  const customer = allCustomers.value.find(c => c.id == customerId)
  if (customer) {
    form.customer_name = customer.customer_name
    form.sales_person = customer.sales_person || ''
    form.contact_name = customer.contact_person || ''
    form.contact_phone = customer.contact_phone || ''

    // 同步客户地址信息 - 通过名称查找对应的code
    if (customer.province || customer.city || customer.district) {
      // 查找省份code
      let provinceCode = ''
      let cityCode = ''
      let districtCode = ''

      // 在 chinaRegionData 中查找省份
      const provinceObj = chinaRegionData.find(p => p.label === customer.province)
      
      if (provinceObj) {
        provinceCode = provinceObj.value

        // 查找城市code
        const cityObj = provinceObj.children?.find(c => c.label === customer.city)
        
        if (cityObj) {
          cityCode = cityObj.value

          // 查找区县code
          const districtObj = cityObj.children?.find(d => d.label === customer.district)
          
          if (districtObj) {
            districtCode = districtObj.value
          }
        }
      }

      // 更新省市区选择器数据
      regionData.value = {
        province: customer.province || '',
        provinceCode: provinceCode,
        city: customer.city || '',
        cityCode: cityCode,
        district: customer.district || '',
        districtCode: districtCode
      }

      // 同步到表单
      form.province = customer.province || ''
      form.provinceCode = provinceCode
      form.city = customer.city || ''
      form.cityCode = cityCode
      form.district = customer.district || ''
      form.districtCode = districtCode
    }

    // 同步详细地址
    if (customer.detail_address) {
      form.detail_address = customer.detail_address
    }

    // 清除地址验证错误
    if (formRef.value) {
      formRef.value.clearValidate('region')
    }

    ElMessage.success('已同步客户地址信息')
  }
}

// 添加其它费用
const addOtherFee = () => {
  if (!form.other_fees) {
    form.other_fees = []
  }
  form.other_fees.push({
    fee_rule_key: '',
    fee_type_id: '',
    fee_type_name: '',
    region_config_index: null,
    pricing_type: '',
    unit: '',
    unit_price: 0,
    quantity: 1,
    amount: 0,
    remark: ''
  })
}

// 删除其它费用
const removeOtherFee = (index) => {
  form.other_fees.splice(index, 1)
}

// 处理快速报价费用类型选择
const handleQuickQuoteFeeChange = (index, feeRuleKey) => {
  const fee = form.other_fees[index]
  if (!feeRuleKey) {
    fee.fee_type_id = ''
    fee.fee_type_name = ''
    fee.region_config_index = null
    fee.pricing_type = ''
    fee.unit = ''
    fee.unit_price = 0
    fee.amount = 0
    return
  }
  
  // 查找选中的费用规则选项
  const selectedOption = feeRuleOptions.value.find(opt => opt.key === feeRuleKey)
  if (selectedOption) {
    fee.fee_type_id = selectedOption.fee_type_id
    fee.fee_type_name = selectedOption.fee_type_name
    fee.region_config_index = selectedOption.region_config_index
    fee.pricing_type = selectedOption.region_config.pricing_type
    fee.unit = selectedOption.region_config.unit
    fee.unit_price = selectedOption.region_config.unit_price || 0
    fee.amount = fee.unit_price * (fee.quantity || 1)
  }
}

// 计算快速报价费用金额
const calculateQuickQuoteFeeAmount = (index) => {
  const fee = form.other_fees[index]
  if (fee) {
    fee.amount = (fee.unit_price || 0) * (fee.quantity || 0)
  }
}

// 添加产品
const addGoodsItem = () => {
  if (!form.goods_items) {
    form.goods_items = []
  }
  form.goods_items.push({
    name: '',
    unit: '件',
    quantity: 1,
    pieces: 1,
    unit_weight: 0,
    total_weight: 0
  })
}

// 删除产品
const removeGoodsItem = (index) => {
  if (form.goods_items && form.goods_items.length > 1) {
    form.goods_items.splice(index, 1)
    // 更新总重量
    const totalWeight = calculateTotalWeight()
    form.weight = totalWeight
  }
}

// 计算产品小计重量（quantity 字段本身就是总重量kg）
const calculateGoodsItemTotal = (index) => {
  const item = form.goods_items[index]
  if (item) {
    const unitWeight = parseFloat(item.unit_weight) || 0
    const pieces = parseFloat(item.pieces) || 0
    // quantity 字段本身就是总重量，优先使用；否则用 unit_weight × pieces 兜底
    const quantity = parseFloat(item.quantity) || (unitWeight * pieces)
    item.quantity = quantity
    item.total_weight = quantity
    // 更新总重量
    const totalWeight = calculateTotalWeight()
    form.weight = totalWeight
  }
}

// 计算总重量
const calculateTotalWeight = () => {
  if (!form.goods_items || form.goods_items.length === 0) {
    return form.weight || 0
  }
  return form.goods_items.reduce((sum, item) => sum + (item.total_weight || 0), 0)
}

// 计算总数量
const calculateTotalQuantity = () => {
  if (!form.goods_items || form.goods_items.length === 0) {
    return form.pieces || 0
  }
  return form.goods_items.reduce((sum, item) => sum + (item.quantity || 0), 0)
}

// 省市区选择数据
const regionData = ref({
  province: '',
  provinceCode: '',
  city: '',
  cityCode: '',
  district: '',
  districtCode: ''
})

const calculationResult = ref(null)

// 当前编辑的报价单ID（用于快速报价编辑）
const editingQuotationId = ref(null)

// 格式化金额数字 - 智能小数位显示
// 整数显示2位小数，小数显示实际位数（最多4位）
const formatAmount = (value) => {
  if (value === null || value === undefined || value === '') return '0.00'
  const num = Number(value)
  if (isNaN(num)) return '0.00'

  // 检查是否为整数
  if (Number.isInteger(num)) {
    return num.toFixed(2) // 整数显示2位小数
  }

  // 小数部分，去除末尾多余的0，最多保留4位
  const str = num.toString()
  if (str.includes('.')) {
    const [intPart, decPart] = str.split('.')
    // 去除末尾的0，但保留有效小数位
    const trimmedDec = decPart.replace(/0+$/, '')
    // 最多保留4位小数
    const finalDec = trimmedDec.slice(0, 4)
    return finalDec ? `${intPart}.${finalDec}` : `${intPart}.00`
  }

  return num.toFixed(2)
}

// 获取计费类型标签
const getPricingTypeLabel = (pricingType) => {
  const typeMap = {
    'fixed_price': '固定价格',
    'weight_based': '按重量计费',
    'tiered_price': '阶梯计费',
    'tiered': '阶梯计费'
  }
  return typeMap[pricingType] || pricingType
}

// 格式化日期时间
const formatDateTime = (value) => {
  if (!value) return '-'
  const date = new Date(value)
  if (isNaN(date.getTime())) return value

  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  const seconds = String(date.getSeconds()).padStart(2, '0')

  return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`
}

// 格式化日期
const formatDate = (value) => {
  if (!value) return '-'
  const date = new Date(value)
  if (isNaN(date.getTime())) return value

  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

// 自定义验证器：验证省市区选择
const validateRegion = (rule, value, callback) => {
  if (!regionData.value.province) {
    callback(new Error('请选择省份'))
  } else if (!regionData.value.city) {
    callback(new Error('请选择城市'))
  } else if (!regionData.value.district) {
    callback(new Error('请选择区县'))
  } else {
    callback()
  }
}

const formRules = {
  customer_id: [{ required: true, message: '请选择客户', trigger: 'change' }],
  region: [{ validator: validateRegion, trigger: 'change' }],
  weight: [{ required: true, message: '请输入实际重量', trigger: 'blur' }],
  vehicle_type_id: [{ required: true, message: '请选择车型', trigger: 'change' }]
}

// 省市区选择变化
const handleRegionChange = (value) => {
  form.province = value.province
  form.provinceCode = value.provinceCode
  form.city = value.city
  form.cityCode = value.cityCode
  form.district = value.district
  form.districtCode = value.districtCode
}

const getStatusType = (status) => {
  const types = {
    draft: 'info',
    confirmed: 'success',
    expired: 'danger'
  }
  return types[status] || 'info'
}

const getStatusText = (status) => {
  const texts = {
    draft: '草稿',
    confirmed: '已确认',
    expired: '已失效'
  }
  return texts[status] || status
}

// 从 LocalStorage 获取报价数据
const getQuotationsFromStorage = () => {
  const stored = localStorage.getItem('quotations')
  if (stored) {
    return JSON.parse(stored)
  }
  return []
}

// 保存报价数据到 LocalStorage
const saveQuotationsToStorage = (quotations) => {
  localStorage.setItem('quotations', JSON.stringify(quotations))
}

const fetchQuotations = async () => {
  loading.value = true
  try {
    const params = {
      page: currentPage.value,
      per_page: pageSize.value,
      keyword: searchQuery.value || undefined,
      customer_id: customerFilter.value || undefined,
      sales_person: salesFilter.value || undefined,
      vehicle_type_id: vehicleTypeFilter.value || undefined,
      contact_name: contactNameFilter.value || undefined,
      contact_phone: contactPhoneFilter.value || undefined,
      goods_name: goodsNameFilter.value || undefined,
      invoice_status: invoiceStatusFilter.value || undefined
    }

    if (dateRange.value && dateRange.value.length === 2) {
      params.date_from = dateRange.value[0]
      params.date_to = dateRange.value[1]
    }

    if (regionFilter.value && regionFilter.value.length > 0) {
      params.province_code = regionFilter.value[0] || undefined
      params.city_code = regionFilter.value[1] || undefined
      params.district_code = regionFilter.value[2] || undefined
    }

    // 清理 undefined 值
    Object.keys(params).forEach(key => {
      if (params[key] === undefined || params[key] === '') {
        delete params[key]
      }
    })

    const result = await getQuotations(params)
    quotationList.value = result.data || []
    total.value = result.total || 0
  } catch (error) {
    console.error('获取报价列表失败:', error)
    ElMessage.error('获取报价列表失败: ' + (error.response?.data?.message || error.message))
    quotationList.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

const setDateRange = (type) => {
  const today = new Date()
  let startDate, endDate

  switch (type) {
    case 'month':
      startDate = new Date(today.getFullYear(), today.getMonth(), 1)
      endDate = today
      break
    case 'quarter':
      const quarter = Math.floor(today.getMonth() / 3)
      startDate = new Date(today.getFullYear(), quarter * 3, 1)
      endDate = today
      break
    case 'half-year':
      const halfYear = Math.floor(today.getMonth() / 6)
      startDate = new Date(today.getFullYear(), halfYear * 6, 1)
      endDate = today
      break
    case 'year':
      startDate = new Date(today.getFullYear(), 0, 1)
      endDate = today
      break
    default:
      return
  }

  dateRange.value = [formatDate(startDate), formatDate(endDate)]
  currentPage.value = 1
  fetchQuotations()
}

const isQuickDateActive = (type) => {
  if (dateRange.value.length !== 2) return false

  const [start, end] = dateRange.value
  const today = new Date()
  let expectedStart, expectedEnd

  switch (type) {
    case 'month':
      expectedStart = formatDate(new Date(today.getFullYear(), today.getMonth(), 1))
      expectedEnd = formatDate(today)
      break
    case 'quarter':
      const quarter = Math.floor(today.getMonth() / 3)
      expectedStart = formatDate(new Date(today.getFullYear(), quarter * 3, 1))
      expectedEnd = formatDate(today)
      break
    case 'half-year':
      const halfYear = Math.floor(today.getMonth() / 6)
      expectedStart = formatDate(new Date(today.getFullYear(), halfYear * 6, 1))
      expectedEnd = formatDate(today)
      break
    case 'year':
      expectedStart = formatDate(new Date(today.getFullYear(), 0, 1))
      expectedEnd = formatDate(today)
      break
    default:
      return false
  }

  return start === expectedStart && end === expectedEnd
}

const handleSearch = () => {
  currentPage.value = 1
  fetchQuotations()
}

const resetFilters = () => {
  searchQuery.value = ''
  customerFilter.value = ''
  salesFilter.value = ''
  vehicleTypeFilter.value = ''
  dateRange.value = []
  regionFilter.value = []
  contactNameFilter.value = ''
  contactPhoneFilter.value = ''
  goodsNameFilter.value = ''
  invoiceStatusFilter.value = ''
  currentPage.value = 1
  fetchQuotations()
}

const handleSizeChange = (val) => {
  pageSize.value = val
  fetchQuotations()
}

const handleCurrentChange = (val) => {
  currentPage.value = val
  fetchQuotations()
}

const handleCalculate = () => {
  // 加载客户数据
  allCustomers.value = getCustomersFromStorage()
  customerOptions.value = allCustomers.value.slice(0, 50)

  // 加载车型数据
  vehicleTypes.value = getVehicleTypesFromStorage()

  // 加载费用规则（旧版本兼容）
  otherFeeRules.value = getOtherFeeRulesFromStorage()
  
  // 加载费用规则 V2 版本
  otherFeeRulesV2.value = getOtherFeeRulesV2FromStorage()

  // 重置表单
  Object.assign(form, {
    customer_id: '',
    customer_name: '',
    sales_person: '',
    contact_name: '',
    contact_phone: '',
    province: '',
    provinceCode: '',
    city: '',
    cityCode: '',
    district: '',
    districtCode: '',
    detail_address: '',
    order_no: '',
    source_order_no: '',
    delivery_date: '',
    weight: 0,
    pieces: 1,
    vehicle_type_id: '',
    goods_name: '',
    goods_items: [
      {
        name: '',
        unit: '件',
        unit_weight: 0,
        quantity: 1,
        total_weight: 0
      }
    ],
    other_fees: [],
    remark: ''
  })
  // 注意：不要清空 vehicleTypes，因为它已经在上面加载了
  regionData.value = {
    province: '',
    provinceCode: '',
    city: '',
    cityCode: '',
    district: '',
    districtCode: ''
  }
  calculationResult.value = null
  // 清空编辑状态（新建报价）
  editingQuotationId.value = null
  dialogVisible.value = true
}

const handleCalculateFreight = async () => {
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  // 计算总重量（从 goods_items 计算）
  const totalWeight = calculateTotalWeight()
  form.weight = totalWeight

  // 使用最新的V4运费规则计算运费（带详细信息）
  // 使用编码而不是名称进行匹配
  const regionCodes = [form.provinceCode, form.cityCode, form.districtCode].filter(Boolean)
  const freightDetail = calculateFreightWithDetail(totalWeight, form.vehicle_type_id, regionCodes)

  // 如果运费规则返回0，使用默认计算逻辑
  const freightAmount = freightDetail.amount
  const finalFreightAmount = freightAmount > 0 ? freightAmount : Math.max(15, 15 + Math.ceil(Math.max(0, form.weight - 1)) * 5)

  // 计算动态其它费用
  const otherFeesDetails = []
  const otherFeesTotal = form.other_fees?.reduce((sum, fee) => {
    // 获取费用类型名称
    const feeTypeName = getFeeNameFromRules(fee.fee_rule_key)
    otherFeesDetails.push({
      name: feeTypeName,
      amount: fee.amount || 0,
      rule_key: fee.fee_rule_key
    })
    return sum + (fee.amount || 0)
  }, 0) || 0

  // 获取运输周期信息（根据省份和城市自动匹配）
  const transportInfo = await getTransportCycleInfo(form.delivery_date, form.provinceCode, form.cityCode)

  calculationResult.value = {
    rule_name: freightAmount > 0 ? (freightDetail.configName || '按运费规则计算') : '默认运费计算',
    actual_weight: form.weight,
    charge_weight: form.weight.toFixed(3),
    freight_amount: finalFreightAmount.toFixed(2),
    other_fees_total: otherFeesTotal.toFixed(2),
    total_amount: (finalFreightAmount + otherFeesTotal).toFixed(2),
    // 运输周期信息
    transport_cycle_days: transportInfo.cycle_days,
    estimated_arrival_date: transportInfo.estimated_arrival_date,
    has_transport_cycle_config: transportInfo.has_config,
    // 详细的计算过程
    freight_detail: freightAmount > 0 ? {
      config_name: freightDetail.configName,
      pricing_type: freightDetail.pricingType,
      tier: freightDetail.tier,
      steps: freightDetail.steps,
      matched_rule: freightDetail.rule
    } : null,
    other_fees_details: otherFeesDetails,
    is_default_calculation: freightAmount === 0
  }

  ElMessage.success('运费计算完成')
}

const handleSave = async () => {
  if (!calculationResult.value) {
    ElMessage.warning('请先计算运费')
    return
  }

  // 构建其它费用明细
  const otherFees = []
  if (form.other_fees && form.other_fees.length > 0) {
    form.other_fees.forEach((fee, index) => {
      const feeTypeName = getFeeNameFromRules(fee.fee_rule_key)
      otherFees.push({
        id: index + 1,
        fee_rule_id: fee.fee_rule_key,
        fee_name: feeTypeName,
        rule_key: fee.fee_rule_key,
        unit_price: fee.unit_price,
        quantity: fee.quantity,
        amount: fee.amount
      })
    })
  }

  // 构建提交数据
  const submitData = {
    order_id: '',
    order_no: form.order_no,
    source_order_no: form.source_order_no,
    delivery_date: form.delivery_date,
    customer_id: form.customer_id,
    customer_name: form.customer_name,
    sales_person: form.sales_person,
    contact_name: form.contact_name,
    contact_phone: form.contact_phone,
    province: form.province,
    province_code: form.provinceCode,
    city: form.city,
    city_code: form.cityCode,
    district: form.district,
    district_code: form.districtCode,
    detail_address: form.detail_address,
    vehicle_type_id: form.vehicle_type_id || null,
    goods_name: form.goods_name,
    charge_weight: parseFloat(calculationResult.value.charge_weight),
    actual_weight: calculateTotalWeight(),
    freight_amount: parseFloat(calculationResult.value.freight_amount),
    other_fees_total: parseFloat(calculationResult.value.other_fees_total),
    other_fees: otherFees,
    total_amount: parseFloat(calculationResult.value.total_amount),
    final_amount: parseFloat(calculationResult.value.total_amount),
    transport_cycle_days: calculationResult.value.transport_cycle_days || null,
    estimated_arrival_date: calculationResult.value.estimated_arrival_date || null,
    status: 'draft',
    remark: form.remark
  }

  try {
    if (editingQuotationId.value) {
      await updateQuotation(editingQuotationId.value, submitData)
      ElMessage.success('报价更新成功')
    } else {
      await createQuotation(submitData)
      ElMessage.success('报价保存成功')
    }

    editingQuotationId.value = null
    dialogVisible.value = false
    fetchQuotations()
  } catch (error) {
    console.error('保存报价单失败:', error)
    ElMessage.error('保存失败: ' + (error.response?.data?.message || error.message))
  }
}

const handleView = async (row) => {
  // 同步最新的发货单数据
  const syncedQuotation = await syncQuotationWithOrder(row)
  currentQuotation.value = syncedQuotation
  viewDialogVisible.value = true

  // 加载版本历史
  await loadQuotationHistory(row.id)
}

// 编辑快速报价
const handleEdit = (row) => {
  // 加载客户数据
  allCustomers.value = getCustomersFromStorage()
  customerOptions.value = allCustomers.value.slice(0, 50)

  // 加载车型数据
  vehicleTypes.value = getVehicleTypesFromStorage()

  // 加载费用规则
  otherFeeRules.value = getOtherFeeRulesFromStorage()
  otherFeeRulesV2.value = getOtherFeeRulesV2FromStorage()

  // 如果没有编码，通过名称查找编码（兼容旧数据）
  let provinceCode = row.provinceCode || ''
  let cityCode = row.cityCode || ''
  let districtCode = row.districtCode || ''

  // 如果编码为空但有名称，尝试查找编码
  if (!provinceCode && row.province) {
    const provinceObj = chinaRegionData.find(p => p.label === row.province)
    if (provinceObj) {
      provinceCode = provinceObj.value
      if (!cityCode && row.city) {
        const cityObj = provinceObj.children?.find(c => c.label === row.city)
        if (cityObj) {
          cityCode = cityObj.value
          if (!districtCode && row.district) {
            const districtObj = cityObj.children?.find(d => d.label === row.district)
            if (districtObj) {
              districtCode = districtObj.value
            }
          }
        }
      }
    }
  }

  // 填充表单数据
  Object.assign(form, {
    customer_id: row.customer_id || '',
    customer_name: row.customer_name || '',
    sales_person: row.sales_name || '',
    contact_name: row.contact_name || '',
    contact_phone: row.contact_phone || '',
    province: row.province || '',
    provinceCode: provinceCode,
    city: row.city || '',
    cityCode: cityCode,
    district: row.district || '',
    districtCode: districtCode,
    detail_address: row.detail_address || '',
    order_no: row.order_no || row.order?.order_no || '',
    source_order_no: row.source_order_no || row.order?.source_order_no || '',
    delivery_date: row.delivery_date || row.order?.delivery_date || '',
    weight: row.actual_weight || 0,
    pieces: row.pieces || 1,
    vehicle_type_id: row.vehicle_type_id ? Number(row.vehicle_type_id) : (row.order?.vehicle_type_id ? Number(row.order.vehicle_type_id) : ''),
    goods_name: row.goods_name || '',
    // 兼容旧数据：如果没有 goods_items，从旧数据转换
    goods_items: row.goods_items && row.goods_items.length > 0 ? row.goods_items.map(item => ({
      ...item,
      pieces: item.pieces || 1,
      // quantity 字段本身就是总重量(kg)，优先使用；否则用 total_weight；最后回退 unit_weight × pieces
      quantity: parseFloat(item.quantity) || parseFloat(item.total_weight) || (parseFloat(item.unit_weight || 0) * (item.pieces || 1)),
      total_weight: parseFloat(item.total_weight) || parseFloat(item.quantity) || (parseFloat(item.unit_weight || 0) * (item.pieces || 1))
    })) : [
      {
        name: row.goods_name || '',
        unit: '件',
        unit_weight: 0,
        pieces: row.pieces || 1,
        quantity: 0,
        total_weight: 0
      }
    ],
    other_fees: row.other_fees_details?.map(fee => ({
      fee_rule_key: fee.fee_rule_id || fee.rule_key || '',
      unit_price: fee.unit_price || 0,
      quantity: fee.quantity || 1,
      amount: fee.amount || 0
    })) || [],
    remark: row.remark || ''
  })

  // 设置区域数据
  regionData.value = {
    province: row.province || '',
    provinceCode: provinceCode,
    city: row.city || '',
    cityCode: cityCode,
    district: row.district || '',
    districtCode: districtCode
  }

  // 设置当前编辑的报价单ID
  editingQuotationId.value = row.id

  // 清空计算结果（需要重新计算）
  calculationResult.value = null

  // 打开对话框
  dialogVisible.value = true
}

// 同步报价单与发货单数据
const syncQuotationWithOrder = (quotation) => {
  console.log('[syncQuotationWithOrder] 开始同步:', { 
    quotation_no: quotation.quotation_no, 
    order_no: quotation.order?.order_no,
    quotation_freight: quotation.freight_amount,
    quotation_order_freight: quotation.order?.freight_amount
  })
  
  if (!quotation.order?.order_no) {
    console.log('[syncQuotationWithOrder] 没有order_no，跳过同步')
    return quotation
  }
  
  // 从 localStorage 获取最新的发货单数据
  const orders = JSON.parse(localStorage.getItem('deliveryOrders') || '[]')
  const latestOrder = orders.find(o => o.order_no === quotation.order.order_no)
  
  console.log('[syncQuotationWithOrder] 找到发货单:', { 
    found: !!latestOrder, 
    order_freight: latestOrder?.freight_amount,
    order_other_fees: latestOrder?.other_fees_detail?.length
  })
  
  if (!latestOrder) {
    return quotation
  }
  
  // 计算其它费用总额
  const otherFeesDetail = latestOrder.other_fees_detail || []
  const otherFeesTotal = otherFeesDetail.reduce((sum, fee) => sum + (fee.amount || 0), 0)
  
  console.log('[syncQuotationWithOrder] 计算其它费用:', { otherFeesTotal, otherFeesCount: otherFeesDetail.length })
  
  // 计算期望的合计金额
  const expectedTotalAmount = (latestOrder.freight_amount || 0) + otherFeesTotal
  
  // 检查数据是否有变化（包括根级别和order对象中的字段）
  const orderChanged = 
    latestOrder.freight_amount !== quotation.order?.freight_amount ||
    latestOrder.freight_amount !== quotation.freight_amount ||
    latestOrder.total_weight !== quotation.order?.total_weight ||
    latestOrder.total_quantity !== quotation.order?.total_quantity ||
    latestOrder.customer_name !== quotation.customer_name ||
    latestOrder.contact_name !== quotation.contact_name ||
    latestOrder.contact_phone !== quotation.contact_phone ||
    otherFeesTotal !== quotation.other_fees_total ||
    expectedTotalAmount !== quotation.total_amount  // 检查合计金额是否正确
  
  console.log('[syncQuotationWithOrder] 数据是否变化:', orderChanged, {
    latest_freight: latestOrder.freight_amount,
    quotation_freight: quotation.freight_amount,
    quotation_order_freight: quotation.order?.freight_amount,
    expected_total: expectedTotalAmount,
    quotation_total: quotation.total_amount
  })
  
  if (orderChanged) {
    // 重新构建其它费用明细，只使用费用类型名称（不包含区域配置）
    const otherFeesDetailsClean = otherFeesDetail.map((fee, idx) => ({
      ...fee,
      fee_name: getFeeNameFromRules(fee.fee_rule_id) || fee.fee_name
    }))
    
    // 构建更新后的 order 对象
    const updatedOrder = {
      ...quotation.order,
      freight_amount: latestOrder.freight_amount,
      total_weight: latestOrder.total_weight,
      total_quantity: latestOrder.total_quantity,
      items: latestOrder.items || [],
      other_fees_detail: otherFeesDetailsClean
    }
    
    // 更新报价单中的发货单数据
    const updatedQuotation = {
      ...quotation,
      customer_name: latestOrder.customer_name,
      contact_name: latestOrder.contact_name,
      contact_phone: latestOrder.contact_phone,
      order: updatedOrder,
      // 同步运费和其它费用到报价单根级别（用于列表显示）
      freight_amount: latestOrder.freight_amount,
      other_fees_total: otherFeesTotal,
      other_fees_details: otherFeesDetailsClean,
      // 重新计算合计金额（使用更新后的运费字段）
      total_amount: calculateTotalAmount({
        ...quotation,
        freight_amount: latestOrder.freight_amount,
        order: updatedOrder,
        other_fees_total: otherFeesTotal
      })
    }
    
    console.log('[syncQuotationWithOrder] 更新后的报价单:', {
      freight_amount: updatedQuotation.freight_amount,
      other_fees_total: updatedQuotation.other_fees_total,
      total_amount: updatedQuotation.total_amount
    })
    
    // 更新 localStorage 中的报价单
    const quotations = getQuotationsFromStorage()
    const index = quotations.findIndex(q => q.id === quotation.id)
    if (index !== -1) {
      quotations[index] = updatedQuotation
      saveQuotationsToStorage(quotations)
      
      // 记录同步更新到版本历史
      const storageKey = `quotation_history_${quotation.id}`
      const storedHistory = localStorage.getItem(storageKey)
      let histories = storedHistory ? JSON.parse(storedHistory) : []
      
      const newVersion = histories.length > 0 ? Math.max(...histories.map(h => h.version)) + 1 : 1
      histories.unshift({
        id: `hist_${quotation.id}_${newVersion}`,
        quotation_id: quotation.id,
        version: newVersion,
        operation_type: 'update',
        operation_data: JSON.parse(JSON.stringify(updatedQuotation)),
        diff_data: {
          freight_amount: { old: quotation.order?.freight_amount, new: latestOrder.freight_amount },
          total_weight: { old: quotation.order?.total_weight, new: latestOrder.total_weight },
          remark: '同步发货单变更'
        },
        remark: '同步发货单变更',
        operator: { name: '系统' },
        operated_at: new Date().toISOString(),
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString()
      })
      
      localStorage.setItem(storageKey, JSON.stringify(histories))
    }
    
    return updatedQuotation
  }
  
  return quotation
}

// 计算报价单总金额
const calculateTotalAmount = (quotation) => {
  // 优先使用根级别的运费字段，如果不存在则使用order对象中的
  const freightAmount = parseFloat(quotation.freight_amount ?? quotation.order?.freight_amount) || 0
  const otherFeesTotal = parseFloat(quotation.other_fees_total) || 0
  const total = freightAmount + otherFeesTotal
  console.log('[calculateTotalAmount] 计算:', { 
    freightAmount, 
    otherFeesTotal, 
    total,
    quotation_freight: quotation.freight_amount,
    quotation_order_freight: quotation.order?.freight_amount
  })
  return total
}

// 版本历史相关
const quotationHistory = ref([])
const historySort = ref('desc')
const historyDialogVisible = ref(false)
const compareDialogVisible = ref(false)
const compareData = ref(null)

// 批量操作相关
const selectedQuotations = ref([])
const batchInvoiceDialogVisible = ref(false)
const batchInvoiceForm = reactive({
  invoice_status: 'invoiced',
  invoice_date: ''
})

// 计算排序后的历史记录
const sortedHistory = computed(() => {
  const sorted = [...quotationHistory.value]
  if (historySort.value === 'asc') {
    return sorted.sort((a, b) => a.version - b.version)
  }
  return sorted.sort((a, b) => b.version - a.version)
})

// 计算对比时的其它费用数据
const compareOtherFees = computed(() => {
  if (!compareData.value) return []
  
  const oldFees = compareData.value.oldVersion.operation_data?.other_fees || []
  const newFees = compareData.value.newVersion.operation_data?.other_fees || []
  
  const result = []
  const allKeys = new Set([...Object.keys(oldFees), ...Object.keys(newFees)])
  
  allKeys.forEach(key => {
    const oldVal = oldFees[key] || 0
    const newVal = newFees[key] || 0
    result.push({
      field: key,
      oldValue: oldVal,
      newValue: newVal,
      changed: oldVal !== newVal
    })
  })
  
  return result
})

// 加载报价单历史记录
const loadQuotationHistory = async (quotationId) => {
  try {
    // 从本地存储获取历史记录
    const storageKey = `quotation_history_${quotationId}`
    const storedHistory = localStorage.getItem(storageKey)
    
    if (storedHistory) {
      quotationHistory.value = JSON.parse(storedHistory)
    } else {
      // 如果没有历史记录，创建一个初始版本
      const initialHistory = [{
        id: `hist_${quotationId}_1`,
        quotation_id: quotationId,
        version: 1,
        operation_type: 'create',
        operation_data: currentQuotation.value,
        diff_data: {},
        remark: '初始创建',
        operator: { name: currentQuotation.value.created_by || '系统' },
        operated_at: currentQuotation.value.created_at || new Date().toISOString(),
        created_at: currentQuotation.value.created_at || new Date().toISOString(),
        updated_at: currentQuotation.value.updated_at || new Date().toISOString()
      }]
      quotationHistory.value = initialHistory
      localStorage.setItem(storageKey, JSON.stringify(initialHistory))
    }
  } catch (error) {
    console.error('加载版本历史失败:', error)
    quotationHistory.value = []
  }
}

// 显示历史记录对话框
const showHistoryDialog = () => {
  historyDialogVisible.value = true
}

// 查看历史版本
const viewHistoryVersion = (history) => {
  // 将历史数据填充到当前查看的报价单
  const historyData = history.operation_data
  currentQuotation.value = {
    ...currentQuotation.value,
    ...historyData,
    _isHistoryVersion: true,
    _historyVersion: history.version
  }
  ElMessage.info(`正在查看版本 ${history.version} 的数据`)
}

// 对比两个版本
const compareVersions = (newVersion, oldVersion) => {
  const oldData = oldVersion.operation_data || {}
  const newData = newVersion.operation_data || {}
  
  // 自动计算差异
  const diffs = {}
  
  // 检查计费重量
  const oldChargeWeight = oldData.order?.charge_weight || oldData.charge_weight
  const newChargeWeight = newData.order?.charge_weight || newData.charge_weight
  if (oldChargeWeight !== newChargeWeight) {
    diffs.charge_weight = true
  }
  
  // 检查运费金额
  const oldFreightAmount = oldData.order?.freight_amount || oldData.freight_amount
  const newFreightAmount = newData.order?.freight_amount || newData.freight_amount
  if (oldFreightAmount !== newFreightAmount) {
    diffs.freight_amount = true
  }
  
  // 检查其它费用合计
  if (oldData.other_fees_total !== newData.other_fees_total) {
    diffs.other_fees_total = true
  }
  
  // 检查优惠金额
  if (oldData.discount_amount !== newData.discount_amount) {
    diffs.discount_amount = true
  }
  
  // 检查合计金额
  if (oldData.total_amount !== newData.total_amount) {
    diffs.total_amount = true
  }
  
  // 检查最终金额
  if (oldData.final_amount !== newData.final_amount) {
    diffs.final_amount = true
  }
  
  // 检查其它费用明细
  const oldOtherFees = oldData.other_fees || {}
  const newOtherFees = newData.other_fees || {}
  if (JSON.stringify(oldOtherFees) !== JSON.stringify(newOtherFees)) {
    diffs.other_fees = true
  }
  
  compareData.value = {
    newVersion,
    oldVersion,
    diffs
  }
  compareDialogVisible.value = true
}

// 表格选择变化
const handleSelectionChange = (selection) => {
  selectedQuotations.value = selection
}

// 显示批量发票设置对话框
const showBatchInvoiceDialog = () => {
  if (selectedQuotations.value.length === 0) {
    ElMessage.warning('请先选择要设置的记录')
    return
  }
  batchInvoiceForm.invoice_status = 'invoiced'
  batchInvoiceForm.invoice_date = new Date().toISOString().split('T')[0]
  batchInvoiceDialogVisible.value = true
}

// 提交批量发票设置
const handleBatchInvoiceSubmit = async () => {
  if (selectedQuotations.value.length === 0) {
    ElMessage.warning('请先选择要设置的记录')
    return
  }

  try {
    await batchInvoiceQuotation({
      ids: selectedQuotations.value.map(item => item.id),
      invoice_status: batchInvoiceForm.invoice_status,
      invoice_date: batchInvoiceForm.invoice_date
    })

    ElMessage.success(`已成功设置 ${selectedQuotations.value.length} 条记录的发票状态`)
    batchInvoiceDialogVisible.value = false
    selectedQuotations.value = []
    fetchQuotations()
  } catch (error) {
    console.error('批量设置发票状态失败:', error)
    ElMessage.error('设置失败: ' + (error.response?.data?.message || error.message))
  }
}

// 获取历史记录类型样式
const getHistoryType = (type) => {
  const typeMap = {
    'create': 'success',
    'update': 'warning',
    'delete': 'danger'
  }
  return typeMap[type] || 'info'
}

// 获取操作类型文本
const getOperationText = (type) => {
  const textMap = {
    'create': '创建',
    'update': '修改',
    'delete': '删除'
  }
  return textMap[type] || type
}

// 获取字段标签
const getFieldLabel = (field) => {
  const labelMap = {
    'charge_weight': '计费重量',
    'actual_weight': '实际重量',
    'volume_weight': '体积重量',
    'freight_amount': '运费金额',
    'other_fees_total': '其它费用合计',
    'discount_amount': '优惠金额',
    'total_amount': '合计金额',
    'final_amount': '最终金额',
    'remark': '备注'
  }
  return labelMap[field] || field
}

// 格式化差异值
const formatDiffValue = (value) => {
  if (value === null || value === undefined) return '-'
  if (typeof value === 'number') return value.toFixed(2)
  return String(value)
}

import * as XLSX from 'xlsx'

const handleExport = (row) => {
  const orderNo = formatOrderNo(row.order?.order_no)
  const isQuickQuote = !row.order_id

  // 创建工作簿
  const wb = XLSX.utils.book_new()
  
  // 构建工作表数据
  const wsData = []
  const merges = [] // 合并单元格配置
  let currentRow = 0

  // 标题行
  wsData.push(['报价单详情'])
  merges.push({ s: { r: currentRow, c: 0 }, e: { r: currentRow, c: 5 } })
  currentRow++
  wsData.push([])
  currentRow++

  // 基本信息区域
  wsData.push(['基本信息'])
  merges.push({ s: { r: currentRow, c: 0 }, e: { r: currentRow, c: 5 } })
  currentRow++
  
  wsData.push(['发货单号：', formatOrderNo(row.order?.order_no), '', '客户名称：', row.customer_name || '-', ''])
  currentRow++
  wsData.push(['销售人员：', row.sales_name || row.order?.sales_name || '-', '', '发货日期：', row.delivery_date || formatDate(row.created_at), ''])
  currentRow++
  wsData.push(['订单号：', row.source_order_no || row.order?.source_order_no || '-', '', '联系人：', row.contact_name || row.order?.contact_name || '-', ''])
  currentRow++
  wsData.push(['联系电话：', row.contact_phone || row.order?.contact_phone || '-', '', '创建时间：', formatDateTime(row.created_at), ''])
  currentRow++
  wsData.push([])
  currentRow++

  // 运费区域
  wsData.push(['运费'])
  merges.push({ s: { r: currentRow, c: 0 }, e: { r: currentRow, c: 5 } })
  currentRow++
  
  wsData.push(['序号', '费用单价', '计费重量', '费用合计', '', ''])
  currentRow++
  const freightUnitPrice = row.charge_weight > 0 ? formatAmount(row.freight_amount / row.charge_weight) : '0.00'
  wsData.push(['1', freightUnitPrice, formatAmount(row.charge_weight), '¥' + formatAmount(row.freight_amount), '', ''])
  currentRow++
  wsData.push([])
  currentRow++

  // 其它费用明细区域
  if (row.other_fees_details && row.other_fees_details.length > 0) {
    wsData.push(['其它费用'])
    merges.push({ s: { r: currentRow, c: 0 }, e: { r: currentRow, c: 5 } })
    currentRow++
    
    wsData.push(['序号', '费用名称', '单价', '数量', '费用价格', ''])
    currentRow++
    row.other_fees_details.forEach((fee, index) => {
      wsData.push([
        String(index + 1),
        fee.fee_name || fee.name || '-',
        formatAmount(fee.unit_price),
        formatAmount(fee.quantity),
        '¥' + formatAmount(fee.amount),
        ''
      ])
      currentRow++
    })
    wsData.push([])
    currentRow++
  }

  // 合计金额
  wsData.push(['', '', '', '合计金额：', '¥' + formatAmount(row.total_amount), ''])
  currentRow++

  // 创建工作表
  const ws = XLSX.utils.aoa_to_sheet(wsData)

  // 设置列宽
  ws['!cols'] = [
    { wch: 12 },  // A列
    { wch: 20 },  // B列
    { wch: 15 },  // C列
    { wch: 15 },  // D列
    { wch: 20 },  // E列
    { wch: 15 }   // F列
  ]

  // 设置合并单元格
  ws['!merges'] = merges

  // 设置样式（通过单元格对象）
  const range = XLSX.utils.decode_range(ws['!ref'])
  for (let R = range.s.r; R <= range.e.r; ++R) {
    for (let C = range.s.c; C <= range.e.c; ++C) {
      const cellAddress = XLSX.utils.encode_cell({ r: R, c: C })
      if (!ws[cellAddress]) continue
      
      // 设置单元格样式
      ws[cellAddress].s = {
        font: { name: 'Microsoft YaHei', sz: 11 },
        alignment: { vertical: 'center', horizontal: 'left' }
      }
      
      // 标题行样式
      if (R === 0) {
        ws[cellAddress].s.font = { name: 'Microsoft YaHei', sz: 16, bold: true }
        ws[cellAddress].s.alignment = { vertical: 'center', horizontal: 'center' }
      }
      
      // 区域标题样式（基本信息、运费等）
      const cellValue = ws[cellAddress].v
      if (cellValue === '基本信息' || cellValue === '运费' || cellValue === '其它费用') {
        ws[cellAddress].s.font = { name: 'Microsoft YaHei', sz: 12, bold: true, color: { rgb: '303133' } }
        ws[cellAddress].s.fill = { fgColor: { rgb: 'F5F7FA' } }
      }
      
      // 表头样式
      if (cellValue === '序号' || cellValue === '费用单价' || cellValue === '计费重量' || 
          cellValue === '费用合计' || cellValue === '费用名称' || cellValue === '单价' || 
          cellValue === '数量' || cellValue === '费用价格') {
        ws[cellAddress].s.font = { name: 'Microsoft YaHei', sz: 11, bold: true }
        ws[cellAddress].s.fill = { fgColor: { rgb: 'F5F7FA' } }
        ws[cellAddress].s.alignment = { vertical: 'center', horizontal: 'center' }
      }
      
      // 合计金额样式
      if (cellValue && String(cellValue).startsWith('合计金额')) {
        ws[cellAddress].s.font = { name: 'Microsoft YaHei', sz: 12, bold: true, color: { rgb: 'F56C6C' } }
      }
      if (cellValue && String(cellValue).startsWith('¥')) {
        ws[cellAddress].s.font = { name: 'Microsoft YaHei', sz: 11, color: { rgb: 'F56C6C' } }
      }
    }
  }

  // 将工作表添加到工作簿
  XLSX.utils.book_append_sheet(wb, ws, '报价单详情')

  // 生成文件并下载
  const fileName = `报价单_${orderNo}_${new Date().toISOString().split('T')[0]}.xlsx`
  XLSX.writeFile(wb, fileName)

  ElMessage.success(`导出成功: ${orderNo}`)
}

const handleDelete = (row) => {
  ElMessageBox.confirm(`确定要删除报价 "${row.quotation_no}" 吗？`, '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(async () => {
    try {
      await deleteQuotation(row.id)
      ElMessage.success('删除成功')
      fetchQuotations()
    } catch (error) {
      console.error('删除报价单失败:', error)
      ElMessage.error('删除失败: ' + (error.response?.data?.message || error.message))
    }
  })
}

// 获取指定费用类型的金额
const getFeeAmount = (row, feeTypeId) => {
  const otherFees = row.other_fees_details || row.other_fees || []
  
  // 查找匹配的费用（按 fee_type_id 匹配，不区分区域配置）
  const fee = otherFees.find(f => {
    // 优先使用 fee_type_id 匹配
    if (f.fee_type_id === feeTypeId) {
      return true
    }
    // 如果没有 fee_type_id，尝试从 fee_rule_id 提取
    if (f.fee_rule_id) {
      // fee_rule_id 格式可能是 FEE_001_0，提取 FEE_001
      const parts = f.fee_rule_id.split('_')
      if (parts.length >= 2 && parts[0] === 'FEE') {
        const extractedFeeTypeId = parts[0] + '_' + parts[1]
        return extractedFeeTypeId === feeTypeId
      }
      return f.fee_rule_id === feeTypeId
    }
    return false
  })
  
  if (fee && fee.amount) {
    return '¥' + formatAmount(fee.amount)
  }
  return '-'
}

// 从其他费用规则获取费用名称（只返回费用类型名称，不包含区域配置）
const getFeeNameFromRules = (feeRuleId) => {
  if (!feeRuleId) return '其他费用'
  
  // 处理 fee_rule_key 格式（如 FEE_003_0），提取 fee_type_id
  // fee_rule_key 格式为: fee_type_id + '_' + region_config_index
  let feeTypeId = feeRuleId
  if (feeRuleId.includes('_')) {
    const parts = feeRuleId.split('_')
    // 如果是 FEE_003_0 这种格式，提取 FEE_003
    if (parts.length >= 2 && parts[0] === 'FEE') {
      feeTypeId = parts[0] + '_' + parts[1]
    }
  }
  
  // 只从 V2 版本获取
  const rulesV2Str = localStorage.getItem('otherFeeRules_v2')
  if (rulesV2Str) {
    const rules = JSON.parse(rulesV2Str)
    // 查找匹配的费用类型（支持 fee_type_id 或 id）
    const rule = rules.find(r => r.fee_type_id === feeTypeId || r.id === feeTypeId)
    if (rule) {
      return rule.fee_type_name || '其他费用'
    }
  }
  
  return '其他费用'
}

// 从发货单数据生成报价数据
const initQuotationsFromOrders = () => {
  const existing = getQuotationsFromStorage()
  
  if (existing.length === 0) {
    // 从 deliveryOrders 读取真实发货单数据
    const ordersStr = localStorage.getItem('deliveryOrders')
    if (ordersStr) {
      const orders = JSON.parse(ordersStr)

      // 为每个发货单生成报价
      const quotations = orders.map((order, index) => {
        const date = new Date(order.delivery_date || order.created_at)
        const dateStr = date.toISOString().slice(0, 10).replace(/-/g, '')

        // 计算各项费用
        const freightAmount = parseFloat(order.freight_amount) || 0
        const packagingFee = parseFloat(order.packaging_fee) || 0
        const insuranceFee = parseFloat(order.insurance_fee) || 0
        const upstairsFee = parseFloat(order.upstairs_fee) || 0

        // 计算其他费用和明细
        let otherFeesTotal = 0
        const otherFeesDetails = []
        if (order.other_fees && order.other_fees.length > 0) {
          otherFeesTotal = order.other_fees.reduce((sum, fee) => sum + (parseFloat(fee.amount) || 0), 0)
          // 构建费用明细，按原始顺序
          order.other_fees.forEach((fee, feeIndex) => {
            // 从规则获取费用名称（只返回费用类型名称，不包含区域配置）
            // 使用 fee_type_id 或 fee_rule_id 获取费用类型名称
            const feeTypeId = fee.fee_type_id || fee.fee_rule_id
            const feeName = getFeeNameFromRules(feeTypeId)
            otherFeesDetails.push({
              id: feeIndex + 1,
              fee_rule_id: fee.fee_rule_id,
              fee_name: feeName,
              unit_price: parseFloat(fee.unit_price) || 0,
              quantity: parseFloat(fee.quantity) || 0,
              amount: parseFloat(fee.amount) || 0,
              remark: fee.remark || ''
            })
          })
        }

        // 计算总重量
        const totalWeight = parseFloat(order.total_weight) || 0

        // 计算合计金额 = 运费 + 包装费 + 保险费 + 上楼费 + 其他费用
        const totalAmount = freightAmount + packagingFee + insuranceFee + upstairsFee + otherFeesTotal

        // 根据目的地自动应用运输周期
        const cycleDays = getTransportCycleDays(order.provinceCode || order.province_code, order.cityCode || order.city_code)
        const estimatedArrivalDate = calculateEstimatedArrivalDate(order.delivery_date, cycleDays)

        return {
          id: order.id || String(Date.now() + index),
          quotation_no: `BJ-${dateStr}-${String(index + 1).padStart(3, '0')}`,
          order_id: order.id,
          customer_id: order.customer_id,
          customer_name: order.customer_name,
          sales_name: order.sales_person || order.sales_name,
          delivery_date: order.delivery_date,
          source_order_no: order.source_order_no,
          contact_name: order.contact_name,
          contact_phone: order.contact_phone,
          province: order.province,
          provinceCode: order.provinceCode || order.province_code,
          city: order.city,
          cityCode: order.cityCode || order.city_code,
          district: order.district,
          districtCode: order.districtCode || order.district_code,
          charge_weight: totalWeight,
          actual_weight: totalWeight,
          volume_weight: totalWeight,
          freight_amount: freightAmount,
          packaging_fee: packagingFee,
          insurance_fee: insuranceFee,
          upstairs_fee: upstairsFee,
          other_fees_total: otherFeesTotal,
          other_fees_details: otherFeesDetails,
          total_amount: totalAmount,
          final_amount: totalAmount,
          // 运输周期信息
          transport_cycle_days: cycleDays,
          estimated_arrival_date: estimatedArrivalDate,
          status: 'confirmed',
          version: 1,
          created_at: order.created_at || date.toISOString(),
          updated_at: order.created_at || date.toISOString(),
          order: {
            id: order.id,
            order_no: order.order_no || order.delivery_order_no,
            customer: {
              id: order.customer_id,
              name: order.customer_name
            },
            sales_name: order.sales_person || order.sales_name,
            source_order_no: order.source_order_no,
            contact_name: order.contact_name,
            contact_phone: order.contact_phone
          }
        }
      })
      
      console.log('Generated', quotations.length, 'quotations')
      saveQuotationsToStorage(quotations)
    } else {
      console.log('No delivery orders found')
    }
  }
}

// 从 localStorage 加载销售选项
const loadSalesOptions = () => {
  try {
    const stored = localStorage.getItem('employees')
    if (stored) {
      const employees = JSON.parse(stored)
      salesOptions.value = employees
        .filter(emp => emp.status === 'active')
        .map(emp => ({ id: emp.id, name: emp.name }))
    }
  } catch (error) {
    console.error('加载销售选项失败:', error)
  }
}

onMounted(() => {
  // 加载所有客户数据
  allCustomers.value = getCustomersFromStorage()
  // 加载销售选项
  loadSalesOptions()
  // 加载车型数据
  vehicleTypes.value = getVehicleTypesFromStorage()
  initQuotationsFromOrders()
  fetchQuotations()
})

// keep-alive 缓存页面：每次进入时刷新报价单列表
onActivated(() => {
  fetchQuotations()
})
</script>

<style scoped>
.quotations-page {
  padding: 0;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.search-card {
  margin-bottom: 20px;
}

.search-card :deep(.el-card__body) {
  padding: 20px;
}

.table-card {
  margin-bottom: 20px;
}

.table-card :deep(.el-card__body) {
  padding: 20px;
}

.search-bar {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.search-bar .search-row {
  display: flex;
  align-items: flex-start;
  padding-bottom: 16px;
  border-bottom: 1px dashed #e4e7ed;
}

.search-bar .search-row:last-child {
  padding-bottom: 0;
  border-bottom: none;
}

.search-bar .filter-form {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 16px;
  width: 100%;
}

.search-bar .filter-form :deep(.el-form-item) {
  margin: 0;
  flex: 0 0 calc(25% - 12px);
  min-width: 220px;
}

.search-bar .filter-form :deep(.el-form-item__label) {
  padding-right: 8px;
  font-size: 13px;
  color: #606266;
  font-weight: 500;
}

.search-bar .filter-form :deep(.el-input),
.search-bar .filter-form :deep(.el-select),
.search-bar .filter-form :deep(.el-cascader),
.search-bar .filter-form :deep(.el-date-editor) {
  width: 100% !important;
}

.search-bar .quick-date-btns {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
}

.search-bar .search-btns {
  margin-left: auto;
  display: flex;
  align-items: center;
  gap: 8px;
}

.search-bar .date-row .filter-form {
  justify-content: flex-start;
}

.search-bar .date-row .search-btns {
  margin-left: auto;
  margin-right: 0 !important;
}

@media screen and (max-width: 1200px) {
  .search-bar .filter-form :deep(.el-form-item) {
    flex: 0 0 calc(33.333% - 11px);
  }
}

@media screen and (max-width: 992px) {
  .search-bar .filter-form :deep(.el-form-item) {
    flex: 0 0 calc(50% - 8px);
  }
}

@media screen and (max-width: 768px) {
  .search-bar .search-row {
    flex-direction: column;
  }

  .search-bar .filter-form :deep(.el-form-item) {
    flex: 1 1 100%;
    width: 100%;
    min-width: auto;
    flex-direction: column;
    align-items: flex-start;
  }

  .search-bar .filter-form :deep(.el-form-item__label) {
    width: 100% !important;
    text-align: left !important;
    justify-content: flex-start !important;
    padding-bottom: 6px;
  }

  .search-bar .filter-form :deep(.el-form-item__content) {
    width: 100%;
  }

  .search-bar .search-btns {
    margin-left: 0;
    width: 100%;
    margin-top: 8px;
  }

  .search-bar .search-btns :deep(.el-button) {
    flex: 1;
  }

  .search-bar .quick-date-btns {
    width: 100%;
  }

  .search-bar .quick-date-btns .el-button {
    flex: 1;
    min-width: 0;
  }

  .search-bar .date-row .search-btns {
    margin-left: 0;
  }
}

.batch-actions {
  margin-bottom: 16px;
  padding: 12px 16px;
  background-color: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 6px;
  display: flex;
  align-items: center;
  gap: 16px;
}

.batch-info {
  color: #0369a1;
  font-weight: 500;
}

.invoice-date {
  font-size: 12px;
  color: #909399;
  margin-top: 4px;
}

.pagination {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}

.result-card {
  margin-top: 20px;
  background-color: #f0f9ff;
}

.result-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

/* 计算详情区域 */
.calculation-detail-section {
  margin-top: 20px;
  padding: 16px;
  background-color: #fff;
  border-radius: 8px;
  border: 1px solid #e4e7ed;
}

.calculation-detail-section .detail-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 15px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid #ebeef5;
}

.calculation-detail-section .detail-title .el-icon {
  font-size: 18px;
  color: #409eff;
}

.calculation-detail-section .detail-item {
  display: flex;
  align-items: center;
  margin-bottom: 12px;
  line-height: 1.6;
}

.calculation-detail-section .detail-label {
  width: 100px;
  color: #606266;
  font-size: 14px;
  flex-shrink: 0;
}

.calculation-detail-section .detail-value {
  flex: 1;
  color: #303133;
  font-size: 14px;
  font-weight: 500;
}

/* 计算步骤样式 */
.calculation-steps {
  margin-top: 16px;
}

.calculation-steps .steps-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 12px;
}

.calculation-steps .steps-list {
  display: flex;
  flex-direction: row;
  gap: 16px;
  overflow-x: auto;
  padding: 12px 0;
}

.calculation-steps .step-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
  min-width: 140px;
  background: #f8f9fa;
  border-radius: 8px;
  border: 1px solid #e4e7ed;
  transition: all 0.2s;
}

.calculation-steps .step-item:hover {
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  transform: translateY(-2px);
}

.calculation-steps .step-item.highlight {
  background: #fdf6ec;
  border-color: #e6a23c;
}

.calculation-steps .step-item.highlight .step-number {
  background: #e6a23c;
  color: #fff;
}

.calculation-steps .step-number {
  width: 28px;
  height: 28px;
  min-width: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #ecf5ff;
  color: #409eff;
  font-size: 13px;
  font-weight: 600;
  border-radius: 50%;
}

.calculation-steps .step-content {
  text-align: center;
}

.calculation-steps .step-title {
  font-size: 13px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 8px;
}

.calculation-steps .step-formula {
  font-size: 11px;
  color: #606266;
  margin-bottom: 4px;
  padding: 4px 8px;
  background: #fff;
  border: 1px solid #e4e7ed;
  border-radius: 4px;
  font-family: 'Consolas', 'Monaco', monospace;
}

.calculation-steps .step-result {
  font-size: 12px;
  color: #67c23a;
  font-weight: 600;
}

/* 默认计算提示 */
.default-calculation-notice {
  margin-top: 20px;
}

/* 基本信息区域 */
.info-section {
  margin-bottom: 20px;
  padding: 16px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.info-section .section-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 12px;
  padding-bottom: 8px;
  border-bottom: 1px solid #e4e7ed;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px 24px;
}

.info-row {
  display: flex;
  line-height: 1.6;
}

.info-label {
  width: 80px;
  color: #606266;
  font-size: 14px;
  flex-shrink: 0;
}

.info-value {
  flex: 1;
  color: #303133;
  font-size: 14px;
  font-weight: 500;
}

/* 费用区域 */
.fee-section {
  margin-bottom: 16px;
}

.fee-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 8px;
  padding-left: 8px;
  border-left: 3px solid #409eff;
}

/* 费用表格 */
.fee-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.fee-table th {
  background-color: #f5f7fa;
  color: #606266;
  font-weight: 600;
  padding: 10px 12px;
  text-align: center;
  border: 1px solid #ebeef5;
}

.fee-table td {
  padding: 10px 12px;
  border: 1px solid #ebeef5;
  color: #303133;
  text-align: center;
}

.fee-table .amount-cell {
  color: #f56c6c;
  font-weight: 600;
}

/* 合计金额区域 */
.total-section {
  margin-top: 20px;
  padding: 16px 20px;
  background-color: #f0f9ff;
  border-radius: 4px;
  text-align: right;
  border: 1px solid #d9ecff;
}

.total-section .total-label {
  font-size: 14px;
  color: #606266;
  margin-right: 12px;
}

.total-section .total-value {
  font-size: 22px;
  font-weight: 600;
  color: #f56c6c;
}

/* 快速报价表单样式 */
.form-section {
  margin-bottom: 20px;
  padding: 16px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.form-section .section-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 16px;
  padding-bottom: 8px;
  border-bottom: 1px solid #e4e7ed;
  display: flex;
  align-items: center;
}

/* 客户选择下拉选项样式 */
.customer-option {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 0;
}

.customer-option .customer-name {
  font-weight: 500;
  color: #303133;
}

.customer-option .customer-contact {
  font-size: 12px;
  color: #909399;
  margin-left: 8px;
}

/* 其它费用列表样式 */
.other-fees-list {
  margin-top: 16px;
}

.other-fee-item {
  margin-bottom: 12px;
  padding: 12px;
  background-color: #fff;
  border-radius: 4px;
  border: 1px solid #e4e7ed;
}

/* 产品表格样式 */
.goods-items-table {
  margin-top: 12px;
}

.goods-items-table .el-input__inner {
  padding: 0 8px;
}

.total-weight-display {
  margin-top: 12px;
}

.total-weight-info {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  padding: 10px 16px;
  background-color: #ecf5ff;
  border-radius: 4px;
}

.total-weight-info .label {
  color: #606266;
  font-size: 14px;
  margin-right: 6px;
}

.total-weight-info .value {
  color: #409eff;
  font-size: 15px;
  font-weight: 600;
}

/* 版本历史样式 */
.version-section {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid #e4e7ed;
}

.version-section .section-title {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.sort-toggle {
  margin-left: auto;
}

.history-item {
  padding: 12px;
  background-color: #f5f7fa;
  border-radius: 8px;
  margin-bottom: 8px;
}

.history-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 8px;
}

.version-tag {
  font-weight: 600;
  color: #409eff;
  font-size: 14px;
}

.operation-type {
  padding: 2px 8px;
  background-color: #e6a23c;
  color: #fff;
  border-radius: 4px;
  font-size: 12px;
}

.operation-type[data-type="create"] {
  background-color: #67c23a;
}

.operation-type[data-type="delete"] {
  background-color: #f56c6c;
}

.operator {
  color: #606266;
  font-size: 13px;
}

.history-remark {
  color: #909399;
  font-size: 13px;
  margin-bottom: 8px;
  font-style: italic;
}

.history-diff {
  margin-top: 8px;
  padding: 8px;
  background-color: #fff;
  border-radius: 4px;
}

.diff-title {
  font-weight: 600;
  color: #303133;
  margin-bottom: 8px;
  font-size: 13px;
}

.diff-list {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.diff-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
}

.diff-field {
  color: #606266;
  min-width: 80px;
}

.diff-old {
  color: #f56c6c;
  text-decoration: line-through;
}

.diff-new {
  color: #67c23a;
  font-weight: 500;
}

.diff-arrow {
  color: #909399;
  font-size: 12px;
}

.history-actions {
  margin-top: 12px;
  display: flex;
  gap: 8px;
}

/* 版本对比样式 */
.compare-container {
  padding: 16px;
}

.compare-header {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 32px;
  margin-bottom: 16px;
}

.compare-version {
  text-align: center;
  padding: 16px 32px;
  background-color: #f5f7fa;
  border-radius: 8px;
  min-width: 150px;
}

.version-title {
  font-size: 18px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 8px;
}

.version-time {
  font-size: 13px;
  color: #909399;
}

.compare-arrow {
  font-size: 32px;
  color: #409eff;
}

.compare-content {
  margin-top: 16px;
}

.compare-section {
  margin-bottom: 24px;
}

.compare-section .section-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 12px;
  padding-left: 8px;
  border-left: 4px solid #409eff;
}

.diff-highlight {
  background-color: #ecf5ff;
  padding: 2px 8px;
  border-radius: 4px;
  color: #409eff;
  font-weight: 600;
}

/* 历史详情表格样式 */
.history-detail-container {
  padding: 16px;
}

.other-fee-item:last-child {
  margin-bottom: 0;
}
</style>
