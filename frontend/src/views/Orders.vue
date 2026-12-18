<template>
  <div class="orders-page">
    <div class="page-header">
      <h2>发货单管理</h2>
      <div class="header-actions">
        <el-button type="primary" @click="handleImageRecognition">
          <el-icon><Camera /></el-icon>
          图片识别
        </el-button>
        <el-button type="success" @click="handleManualCreate">
          <el-icon><EditPen /></el-icon>
          手动录入
        </el-button>
      </div>
    </div>

    <el-card class="search-card">
      <div class="search-bar">
        <div class="search-row">
          <el-form :inline="true" :model="searchForm" class="filter-form">
            <el-form-item label="关键词">
              <el-input
                v-model="searchForm.keyword"
                placeholder="发货单号/订单号/客户名称"
                clearable
                style="width: 200px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="发货单号">
              <el-input
                v-model="searchForm.order_no"
                placeholder="发货单号"
                clearable
                style="width: 150px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="订单号">
              <el-input
                v-model="searchForm.source_order_no"
                placeholder="订单号"
                clearable
                style="width: 150px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="客户名称">
              <el-input
                v-model="searchForm.customer_name"
                placeholder="客户名称"
                clearable
                style="width: 180px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
          </el-form>
        </div>
        <div class="search-row">
          <el-form :inline="true" :model="searchForm" class="filter-form">
            <el-form-item label="销售">
              <el-select
                v-model="searchForm.sales_person"
                placeholder="请选择销售"
                clearable
                style="width: 140px"
              >
                <el-option
                  v-for="emp in employees"
                  :key="emp.id"
                  :label="emp.name"
                  :value="emp.name"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="车型">
              <el-select
                v-model="searchForm.vehicle_type_id"
                placeholder="请选择车型"
                clearable
                style="width: 150px"
              >
                <el-option
                  v-for="type in vehicleTypes"
                  :key="type.id"
                  :label="type.name"
                  :value="type.id"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="省市区">
              <el-cascader
                v-model="searchForm.regionFilter"
                :options="regionData"
                :props="{ value: 'value', label: 'label', children: 'children' }"
                placeholder="请选择省市区"
                clearable
                style="width: 220px"
              />
            </el-form-item>
            <el-form-item label="联系人">
              <el-input
                v-model="searchForm.contact_name"
                placeholder="联系人姓名"
                clearable
                style="width: 140px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="联系电话">
              <el-input
                v-model="searchForm.contact_phone"
                placeholder="联系电话"
                clearable
                style="width: 150px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
          </el-form>
        </div>
        <div class="search-row date-row">
          <el-form :inline="true" :model="searchForm" class="filter-form">
            <el-form-item label="发货日期">
              <el-date-picker
                v-model="searchForm.dateRange"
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
                  :type="searchForm.dateRange.length === 2 && isQuickDateActive(option.value) ? 'primary' : ''"
                  @click="setDateRange(option.value)"
                >
                  {{ option.label }}
                </el-button>
              </div>
            </el-form-item>
            <el-form-item class="search-btns">
              <el-button type="primary" @click="handleSearch">
                <el-icon><Search /></el-icon>
                搜索
              </el-button>
              <el-button @click="resetSearch">
                <el-icon><Refresh /></el-icon>
                重置
              </el-button>
            </el-form-item>
          </el-form>
        </div>
      </div>
    </el-card>

    <el-card class="table-card">
      <div class="table-wrapper">
        <el-table
          :data="orders"
          v-loading="loading"
          stripe
          :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266', height: '44px' }"
          :cell-style="{ padding: '10px 0' }"
          max-height="600"
          class="data-table"
        >
          <el-table-column type="index" label="序号" width="50" align="center" fixed="left" />
          <el-table-column label="发货单号" width="150" sortable>
            <template #default="{ row }">
              {{ formatOrderNo(row.order_no) }}
            </template>
          </el-table-column>
          <el-table-column prop="delivery_date" label="发货日期" width="100" sortable>
            <template #default="{ row }">
              {{ formatDisplayDate(row.delivery_date) }}
            </template>
          </el-table-column>
          <el-table-column prop="customer_name" label="客户名称" min-width="140" show-overflow-tooltip />
          <el-table-column prop="source_order_no" label="订单号" width="120" />
          <el-table-column prop="sales_person" label="销售" width="80" align="center" />
          <el-table-column label="地址" min-width="180" show-overflow-tooltip>
            <template #default="{ row }">
              {{ getFullAddress(row) }}
            </template>
          </el-table-column>
          <el-table-column prop="total_quantity" label="数量" width="70" align="right" />
          <el-table-column label="重量(kg)" width="100" align="right" sortable
            :sort-method="(a,b) => getOrderTotalWeight(a) - getOrderTotalWeight(b)">
            <template #default="{ row }">
              <span class="amount-cell">{{ formatNumber(getOrderTotalWeight(row)) }}</span>
            </template>
          </el-table-column>
          <el-table-column prop="freight_amount" label="运费" width="100" align="right" sortable>
            <template #default="{ row }">
              <span class="amount-cell total">¥{{ formatNumber(row.freight_amount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="120" align="center" fixed="right">
            <template #default="{ row }">
              <el-button type="primary" link size="small" @click="handleEdit(row)">
                <el-icon><Edit /></el-icon>
                编辑
              </el-button>
              <el-button type="danger" link size="small" @click="handleDelete(row)">
                <el-icon><Delete /></el-icon>
                删除
              </el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <el-pagination
        v-model:current-page="pagination.page"
        v-model:page-size="pagination.pageSize"
        :total="pagination.total"
        :page-sizes="[10, 20, 50, 100]"
        layout="total, sizes, prev, pager, next, jumper"
        @size-change="handleSizeChange"
        @current-change="handlePageChange"
        class="pagination"
      />
    </el-card>

    <!-- 新增/查看发货单弹窗 -->
    <el-dialog
      v-model="dialogVisible"
      :title="dialogTitle"
      width="80%"
      :max-width="1200"
      :fullscreen="isMobile"
      :close-on-click-modal="false"
      class="order-dialog"
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="100px"
        class="order-form"
      >
        <!-- 发货单信息 -->
        <div class="section-header with-bg">
          <span class="section-title">发货单信息</span>
          
        </div>
        
        <el-row :gutter="24">
          <el-col :span="8">
            <el-form-item label="客户名称" prop="customer_id" class="form-item-required">
              <el-select
                v-model="form.customer_id"
                placeholder="请选择客户"
                filterable
                clearable
                :loading="customerLoading"
                class="form-select"
                @change="handleCustomerChange"
                @visible-change="(visible) => visible && searchCustomers('')"
              >
                <el-option
                  v-for="customer in customers"
                  :key="customer.id"
                  :label="customer.customer_name"
                  :value="customer.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="所属部门">
              <el-select
                v-model="form.customer_department_id"
                placeholder="请选择部门"
                filterable
                clearable
                class="form-select"
                :disabled="!form.customer_id"
                @change="handleDepartmentChange"
              >
                <el-option
                  v-for="dept in customerDepartments"
                  :key="dept.id"
                  :label="dept.name"
                  :value="dept.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="发货日期" prop="delivery_date" class="form-item-required">
              <el-date-picker
                v-model="form.delivery_date"
                type="date"
                placeholder="选择日期"
                value-format="YYYY-MM-DD"
                class="form-date-picker"
              />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="销售人员" prop="sales_person_id">
              <el-select
                v-model="form.sales_person_id"
                placeholder="请选择销售人员"
                filterable
                clearable
                class="form-select"
                @change="handleSalesPersonChange"
              >
                <el-option
                  v-for="employee in employees"
                  :key="employee.id"
                  :label="employee.name"
                  :value="employee.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="24">
          <el-col :span="6">
            <el-form-item label="发货单号" prop="delivery_order_no">
              <el-input v-model="form.delivery_order_no" placeholder="请输入发货单号" class="form-input" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="订单号" prop="source_order_no">
              <el-input v-model="form.source_order_no" placeholder="请输入订单号" class="form-input" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="联系人" prop="contact_name">
              <el-input v-model="form.contact_name" placeholder="自动填充联系人" class="form-input" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="联系电话" prop="contact_phone">
              <el-input v-model="form.contact_phone" placeholder="自动填充电话" class="form-input" />
            </el-form-item>
          </el-col>
        </el-row>

        <!-- 地址信息 -->
        <div class="section-header with-bg">
          <span class="section-title">地址信息</span>
          
        </div>

        <el-row :gutter="24">
          <el-col :span="24">
            <el-form-item label="省市区" required class="form-item-required">
              <div class="address-select-group">
                <el-select
                  v-model="form.province"
                  placeholder="选择省份"
                  class="address-select"
                  @change="handleProvinceChange"
                >
                  <el-option
                    v-for="province in provinces"
                    :key="province.code"
                    :label="province.name"
                    :value="province.name"
                  />
                </el-select>
                <el-select
                  v-model="form.city"
                  placeholder="选择城市"
                  class="address-select"
                  @change="handleCityChange"
                  :disabled="!form.province"
                >
                  <el-option
                    v-for="city in cities"
                    :key="city.code"
                    :label="city.name"
                    :value="city.name"
                  />
                </el-select>
                <el-select
                  v-model="form.district"
                  placeholder="选择区县"
                  class="address-select"
                  :disabled="!form.city"
                  @change="handleDistrictChange"
                >
                  <el-option
                    v-for="district in districts"
                    :key="district.code"
                    :label="district.name"
                    :value="district.name"
                  />
                </el-select>
              </div>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="24">
          <el-col :span="24">
            <el-form-item label="详细地址" prop="detail_address" class="form-item-required">
              <el-input v-model="form.detail_address" placeholder="请输入详细地址" class="form-input" />
            </el-form-item>
          </el-col>
        </el-row>

        <!-- 车辆信息 -->
        <div class="section-header with-bg">
          <span class="section-title">车辆信息</span>
          
        </div>
        <el-row :gutter="24">
          <el-col :span="12">
            <el-form-item label="选择车型" class="vehicle-select-item">
              <div class="vehicle-select-wrapper">
                <el-select 
                  v-model="form.special_vehicle_type_id" 
                  placeholder="请选择车型（用于运费计算）" 
                  clearable
                  class="form-select"
                  :teleported="false"
                >
                  <el-option
                    v-for="type in vehicleTypes"
                    :key="type.id"
                    :label="type.name"
                    :value="type.id"
                  />
                </el-select>
                <div v-if="form.special_vehicle_type_id" class="selected-vehicle-info">
                  已选择: {{ getVehicleTypeName(form.special_vehicle_type_id) }}
                </div>
              </div>
            </el-form-item>
          </el-col>
        </el-row>

        <!-- 发货单明细 -->
        <div class="section-header with-bg">
          <span class="section-title">发货单明细</span>
          <el-button type="primary" link @click="addItem">
            <el-icon><Plus /></el-icon>
            添加商品
          </el-button>
        </div>

        <div class="items-section">

          <!-- 批量操作工具栏 -->
          <div class="batch-actions-bar" v-if="form.items.length > 1">
            <el-checkbox v-model="selectAllItems" @change="handleSelectAllItems">全选</el-checkbox>
            <el-select
              v-model="batchUnit"
              placeholder="批量设置单位"
              size="small"
              style="width: 120px; margin-left: 12px;"
              @change="batchSetUnit"
            >
              <el-option
                v-for="unit in availableUnits"
                :key="unit.code"
                :label="unit.name"
                :value="unit.code"
              />
            </el-select>
            <el-button type="primary" link size="small" @click="batchSetUnit" :disabled="selectedItems.length === 0">
              应用到选中项
            </el-button>
          </div>

          <el-table
            :data="form.items"
            border
            stripe
            :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266' }"
            :cell-style="{ padding: '8px 4px' }"
            row-class-name="table-row-hover"
            class="order-items-table"
            @selection-change="handleItemSelectionChange"
          >
            <el-table-column type="selection" width="36" align="center" v-if="form.items.length > 1" />
            <el-table-column type="index" label="序号" width="60" align="center" />
            <el-table-column label="存货名称" min-width="120" show-overflow-tooltip>
              <template #default="{ $index }">
                <el-input v-model="form.items[$index].goods_name" placeholder="请输入存货名称" />
              </template>
            </el-table-column>
            <el-table-column label="单重(kg)" width="105" align="center">
              <template #default="{ $index }">
                <el-input-number
                  v-model="form.items[$index].unit_weight"
                  :min="0"
                  :precision="2"
                  :controls="false"
                  style="width: 100%"
                  @change="recalculateTotals"
                />
              </template>
            </el-table-column>
            <el-table-column label="件数" width="90" align="center">
              <template #default="{ $index }">
                <el-input-number
                  v-model="form.items[$index].pieces"
                  :min="1"
                  :precision="0"
                  :controls="false"
                  style="width: 100%"
                  @change="recalculateTotals"
                />
              </template>
            </el-table-column>
            <el-table-column label="数量" width="95" align="center">
              <template #default="{ $index }">
                <el-input-number
                  v-model="form.items[$index].quantity"
                  :min="0"
                  :precision="0"
                  :controls="false"
                  style="width: 100%"
                  @change="recalculateTotals"
                />
              </template>
            </el-table-column>
            <el-table-column label="单位" width="120" align="center">
              <template #default="{ $index }">
                <el-select
                  v-model="form.items[$index].unit"
                  placeholder="单位"
                  style="width: 100%"
                  filterable
                  allow-create
                  default-first-option
                  @change="(val) => handleUnitChange($index, val)"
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
            <el-table-column label="批号" width="100" align="center">
              <template #default="{ $index }">
                <el-input v-model="form.items[$index].batch_no" placeholder="批号" />
              </template>
            </el-table-column>
            <el-table-column label="货位" width="90" align="center">
              <template #default="{ $index }">
                <el-input v-model="form.items[$index].location" placeholder="货位" />
              </template>
            </el-table-column>
            <el-table-column label="操作" width="50" align="center" fixed="right">
              <template #default="{ $index }">
                <el-button type="danger" link @click="removeItem($index)">
                  <el-icon><Delete /></el-icon>
                </el-button>
              </template>
            </el-table-column>
          </el-table>
        </div>

        <!-- 其它费用 -->
        <div class="section-header with-bg">
          <span class="section-title">其它费用</span>
          <el-button type="primary" link @click="addOtherFee">
            <el-icon><Plus /></el-icon>添加费用
          </el-button>
        </div>

        <!-- 编辑模式 -->
        <div v-if="!isEdit" class="items-section">

          <el-table
            :data="form.other_fees"
            border
            stripe
            :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266' }"
            :cell-style="{ padding: '12px 8px' }"
            row-class-name="table-row-hover"
            class="order-items-table other-fees-table"
            style="width: 100%"
          >
            <el-table-column type="index" label="序号" width="60" align="center" />
            <el-table-column label="费用类型" min-width="280" show-overflow-tooltip>
              <template #default="{ $index }">
                <el-select v-model="form.other_fees[$index].fee_rule_key" placeholder="请选择费用类型" style="width: 100%" @change="handleFeeRuleChangeV2($index)">
                  <template #prefix>
                    <span v-if="form.other_fees[$index].fee_rule_key" class="fee-rule-label">{{ getFeeRuleLabel(form.other_fees[$index].fee_rule_key) }}</span>
                  </template>
                  <el-option
                    v-for="option in feeRuleOptions"
                    :key="option.key"
                    :label="option.label"
                    :value="option.key"
                  />
                </el-select>
              </template>
            </el-table-column>
            <el-table-column label="计费方式" width="100" align="center">
              <template #default="{ $index }">
                <el-tag size="small" v-if="form.other_fees[$index].pricing_type">
                  {{ getPricingTypeText(form.other_fees[$index].pricing_type) }}
                </el-tag>
                <span v-else>-</span>
              </template>
            </el-table-column>
            <el-table-column label="单价" width="130" align="right">
              <template #default="{ $index }">
                <div class="unit-price-cell">
                  <el-input-number 
                    v-model="form.other_fees[$index].unit_price" 
                    :min="0" 
                    :precision="2" 
                    :controls="false" 
                    style="width: 100%"
                    disabled
                  />
                  <span class="unit-text">/{{ form.other_fees[$index].unit || '-' }}</span>
                </div>
              </template>
            </el-table-column>
            <el-table-column label="数量" width="100" align="right">
              <template #default="{ $index }">
                <div class="quantity-cell">
                  <el-input-number 
                    v-model="form.other_fees[$index].quantity" 
                    :min="0" 
                    :precision="2" 
                    :controls="false" 
                    style="width: 100%"
                    @change="calculateFeeAmount($index)"
                  />
                </div>
              </template>
            </el-table-column>
            <el-table-column label="金额" width="140" align="right">
              <template #default="{ $index }">
                <el-input-number 
                  v-model="form.other_fees[$index].amount" 
                  :min="0" 
                  :precision="2" 
                  :controls="false" 
                  style="width: 100%" 
                  disabled 
                />
              </template>
            </el-table-column>
            <el-table-column label="备注" min-width="140" show-overflow-tooltip>
              <template #default="{ $index }">
                <el-input v-model="form.other_fees[$index].remark" placeholder="备注" />
              </template>
            </el-table-column>
            <el-table-column label="操作" width="55" align="center" fixed="right">
              <template #default="{ $index }">
                <el-button type="danger" link @click="removeOtherFee($index)">
                  <el-icon><Delete /></el-icon>
                </el-button>
              </template>
            </el-table-column>
          </el-table>
        </div>

        <!-- 查看/编辑模式 - 支持编辑费用明细 -->
        <div v-else class="items-section">
          <el-table
            :data="form.other_fees"
            border
            stripe
            :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266' }"
            :cell-style="{ padding: '12px 8px' }"
            row-class-name="table-row-hover"
            class="order-items-table other-fees-table"
            style="width: 100%"
          >
            <el-table-column type="index" label="序号" width="60" align="center" />
            <el-table-column label="费用类型" min-width="280">
              <template #default="{ $index }">
                <el-select v-model="form.other_fees[$index].fee_rule_key" placeholder="请选择费用类型" style="width: 100%" @change="handleFeeRuleChangeV2($index)">
                  <template #prefix>
                    <span v-if="form.other_fees[$index].fee_rule_key" class="fee-rule-label">{{ getFeeRuleLabel(form.other_fees[$index].fee_rule_key) }}</span>
                  </template>
                  <el-option
                    v-for="option in feeRuleOptions"
                    :key="option.key"
                    :label="option.label"
                    :value="option.key"
                  />
                </el-select>
              </template>
            </el-table-column>
            <el-table-column label="计费方式" width="100" align="center">
              <template #default="{ $index }">
                <el-tag size="small" v-if="form.other_fees[$index].pricing_type">
                  {{ getPricingTypeText(form.other_fees[$index].pricing_type) }}
                </el-tag>
                <span v-else>-</span>
              </template>
            </el-table-column>
            <el-table-column label="单价" width="140" align="right">
              <template #default="{ $index }">
                <div class="unit-price-cell">
                  <el-input-number 
                    v-model="form.other_fees[$index].unit_price" 
                    :min="0" 
                    :precision="2" 
                    :controls="false" 
                    size="default" 
                    style="width: 100%"
                    disabled
                  />
                  <span class="unit-text">/{{ form.other_fees[$index].unit || '-' }}</span>
                </div>
              </template>
            </el-table-column>
            <el-table-column label="数量" width="120" align="right">
              <template #default="{ $index }">
                <div class="quantity-cell">
                  <el-input-number 
                    v-model="form.other_fees[$index].quantity" 
                    :min="0" 
                    :precision="2" 
                    :controls="false" 
                    size="default" 
                    style="width: 100%"
                    @change="calculateFeeAmount($index)"
                  />
                </div>
              </template>
            </el-table-column>
            <el-table-column label="金额" width="140" align="right">
              <template #default="{ $index }">
                <el-input-number 
                  v-model="form.other_fees[$index].amount" 
                  :min="0" 
                  :precision="2" 
                  :controls="false" 
                  size="default" 
                  style="width: 100%" 
                  disabled 
                />
              </template>
            </el-table-column>
            <el-table-column label="备注" min-width="150">
              <template #default="{ $index }">
                <el-input v-model="form.other_fees[$index].remark" placeholder="备注" size="default" />
              </template>
            </el-table-column>
            <el-table-column label="操作" width="60" align="center" fixed="right">
              <template #default="{ $index }">
                <el-button type="danger" link size="default" @click="removeOtherFee($index)">
                  <el-icon><Delete /></el-icon>
                </el-button>
              </template>
            </el-table-column>
          </el-table>
        </div>

        <!-- 运费信息展示模块 -->
        <div class="freight-info-section" v-if="form.province && form.city && form.special_vehicle_type_id">
          <div class="section-header with-bg freight-header" @click="freightCalculationDetail.isExpanded = !freightCalculationDetail.isExpanded" style="cursor: pointer;">
            <span class="section-title">
              <el-icon><Van /></el-icon>
              运费计算详情
            </span>
            <div class="header-right">
              <el-tag :type="freightCalculationDetail.matchedRule ? 'success' : 'warning'" size="small" style="margin-right: 8px;">
                {{ freightCalculationDetail.matchedRule ? '已匹配规则' : '未匹配规则' }}
              </el-tag>
              <el-icon class="expand-icon" :class="{ 'is-expanded': freightCalculationDetail.isExpanded }">
                <ArrowDown />
              </el-icon>
            </div>
          </div>
          
          <div class="freight-detail-content" v-show="freightCalculationDetail.isExpanded">
            <!-- 基础信息 -->
            <div class="freight-base-info">
              <div class="info-item">
                <span class="info-label">配送地址：</span>
                <span class="info-value">{{ form.province }} {{ form.city }} {{ form.district }} {{ form.detail_address }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">车型：</span>
                <span class="info-value">{{ getVehicleTypeName(form.special_vehicle_type_id) }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">商品总重量：</span>
                <span class="info-value highlight-weight">{{ Number(form.total_weight || 0).toFixed(2) }} kg</span>
              </div>
            </div>

            <!-- 匹配的规则信息 -->
            <div class="freight-rule-info" v-if="freightCalculationDetail.matchedRule">
              <div class="rule-header">
                <span class="rule-title">应用的运费规则</span>
              </div>
              <div class="rule-detail">
                <div class="rule-item">
                  <span class="rule-label">规则名称：</span>
                  <span class="rule-value">{{ freightCalculationDetail.configName || freightCalculationDetail.matchedRule.rule_name || freightCalculationDetail.matchedRule.name || freightCalculationDetail.matchedRule.id || '未命名规则' }}</span>
                </div>
                <div class="rule-item">
                  <span class="rule-label">计费类型：</span>
                  <span class="rule-value">{{ getPricingTypeLabel(freightCalculationDetail.pricingType || freightCalculationDetail.matchedRule.pricing_type) }}</span>
                </div>
                <div class="rule-item" v-if="freightCalculationDetail.matchedRule.minimum_charge > 0">
                  <span class="rule-label">最低收费：</span>
                  <span class="rule-value">¥{{ freightCalculationDetail.matchedRule.minimum_charge?.toFixed(2) }}</span>
                </div>
              </div>
            </div>

            <!-- 计算过程 -->
            <div class="freight-calculation-process" v-if="freightCalculationDetail.calculationSteps.length > 0">
              <div class="process-header">
                <span class="process-title">计算过程</span>
              </div>
              <div class="process-steps">
                <div 
                  v-for="(step, index) in freightCalculationDetail.calculationSteps" 
                  :key="index"
                  class="process-step"
                  :class="{ 'highlight-step': step.isHighlight }"
                >
                  <div class="step-number">{{ index + 1 }}</div>
                  <div class="step-content">
                    <div class="step-title">{{ step.title }}</div>
                    <div class="step-formula" v-if="step.formula">
                      <code>{{ step.formula }}</code>
                    </div>
                    <div class="step-result" v-if="step.result">
                      = {{ step.result }}
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- 费用明细 -->
            <div class="freight-fee-detail" v-if="freightCalculationDetail.matchedRule">
              <div class="fee-detail-header">
                <span class="fee-detail-title">费用明细</span>
              </div>
              <div class="fee-detail-content">
                <div class="fee-row" v-if="(freightCalculationDetail.pricingType === 'tiered_price' || freightCalculationDetail.pricingType === 'tiered') && freightCalculationDetail.matchedTier">
                  <span class="fee-name">阶梯计费</span>
                  <span class="fee-range">{{ freightCalculationDetail.matchedTier.min }} - {{ freightCalculationDetail.matchedTier.max || '∞' }} kg</span>
                  <span class="fee-price">¥{{ freightCalculationDetail.matchedTier.price?.toFixed(2) }}/kg</span>
                </div>
                <div class="fee-row" v-else-if="freightCalculationDetail.pricingType === 'fixed_price'">
                  <span class="fee-name">固定费用</span>
                  <span class="fee-price">¥{{ freightCalculationDetail.matchedRule.price?.toFixed(2) }}/单</span>
                </div>
                <div class="fee-row" v-else>
                  <span class="fee-name">按重量计费</span>
                  <span class="fee-price">¥{{ freightCalculationDetail.matchedRule.price?.toFixed(2) }}/kg</span>
                </div>
              </div>
            </div>

            <!-- 最终运费结果 -->
            <div class="freight-final-result">
              <div class="result-label">运费合计</div>
              <div class="result-value" :class="{ 'has-value': form.freight_amount > 0 }">
                ¥{{ Number(form.freight_amount || 0).toFixed(2) }}
              </div>
            </div>

            <!-- 未匹配规则提示 -->
            <div class="freight-no-rule" v-if="!freightCalculationDetail.matchedRule">
              <el-alert
                title="未找到匹配的运费规则"
                type="warning"
                :closable="false"
                show-icon
              >
                <template #default>
                  <div class="no-rule-tips">
                    <p>当前地址和车型组合没有匹配的运费规则，请检查：</p>
                    <ul>
                      <li>运费规则管理中的区域配置</li>
                      <li>车型设置是否正确</li>
                      <li>规则是否已启用</li>
                    </ul>
                  </div>
                </template>
              </el-alert>
            </div>
          </div>
        </div>

        <!-- 整单备注 -->
        <div class="section-header with-bg">
          <span class="section-title">整单备注</span>
          
        </div>

        <div class="remark-section-simple">
          <el-input
            v-model="form.remark"
            type="textarea"
            :rows="3"
            placeholder="请输入整单备注信息（如特殊要求、注意事项等）"
            class="remark-input"
          />
        </div>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleSubmit" :loading="submitLoading">
          确定
        </el-button>
      </template>
    </el-dialog>

    <!-- 图片上传与OCR识别弹窗 -->
    <el-dialog
      v-model="uploadDialogVisible"
      title="上传发货单图片进行识别"
      width="80%"
      :max-width="1200"
      :close-on-click-modal="false"
      class="ocr-dialog"
      :fullscreen="isMobile"
      @close="handleUploadDialogClose"
    >
      <div class="ocr-upload-section">
        <!-- 多图片上传区域 - 始终显示 -->
        <div class="multi-upload-area" :class="{ 'with-result': currentOcrResult }">
          <div class="upload-area-header" v-if="currentOcrResult">
            <h4>已上传图片 ({{ batchOcrFiles.length }}/10)</h4>
            <p class="upload-hint">可继续添加更多图片，系统会自动合并识别结果</p>
          </div>
          <!-- 上传进度遮罩 -->
          <div v-if="isRecognizing" class="upload-overlay">
            <div class="upload-overlay-content">
              <el-icon class="upload-overlay-icon"><Loading /></el-icon>
              <div class="upload-overlay-text">正在识别图片，请稍候...</div>
              <div class="upload-overlay-subtext">预计需要 10-30 秒</div>
            </div>
          </div>
          
          <el-upload
            ref="uploadRef"
            class="multi-upload"
            drag
            action="/api/ocr/upload-and-recognize?async=false"
            name="image"
            :headers="uploadHeaders"
            :on-success="handleOcrSuccess"
            :on-error="handleOcrError"
            :on-progress="handleSingleUploadProgress"
            :before-upload="beforeImageUpload"
            :on-change="handleUploadChange"
            :on-remove="handleUploadRemove"
            :file-list="uploadFileList"
            accept=".jpg,.jpeg,.png"
            multiple
            :limit="10"
            :disabled="isRecognizing"
          >
            <el-icon class="el-icon--upload"><upload-filled /></el-icon>
            <div class="el-upload__text">
              拖拽文件到此处或 <em>点击上传</em>
            </div>
            <template #tip>
              <div class="el-upload__tip">
                <p>支持 JPG、PNG 格式，单张大小不超过 5MB，最多上传 10 张</p>
                <p class="ocr-hint">上传后将自动进行OCR识别，提取发货单信息</p>
              </div>
            </template>
          </el-upload>

          <!-- 图片预览缩略图列表 -->
          <div v-if="batchOcrFiles.length > 0" class="ocr-image-preview-list">
            <div class="preview-list-header">
              <span class="preview-list-title">已上传图片 ({{ batchOcrFiles.length }}/10)</span>
              <span class="preview-list-hint">点击图片可放大查看</span>
            </div>
            <div class="preview-image-grid">
              <div
                v-for="(file, index) in batchOcrFiles"
                :key="index"
                class="preview-image-item"
                @click="openImagePreview(getFilePreviewUrl(file))"
              >
                <img :src="getFilePreviewUrl(file)" :alt="file.name" class="preview-thumb" />
                <div class="preview-image-overlay">
                  <el-icon><ZoomIn /></el-icon>
                </div>
                <div class="preview-image-name">{{ file.name }}</div>
              </div>
            </div>
          </div>
        </div>

        <!-- OCR识别结果展示与校准 -->
        <div v-if="currentOcrResult" class="ocr-result-section">
          <div class="result-header">
            <div class="header-left">
              <h4>识别结果</h4>
              <el-tag :type="confidenceType" size="small">
                置信度: {{ (currentOcrResult.confidence * 100).toFixed(0) }}%
              </el-tag>
              <el-tag v-if="needsCalibration" type="warning" size="small" effect="dark">
                需要校准
              </el-tag>
              <el-tag v-if="batchOcrFiles.length < 10" type="info" size="small">
                已上传 {{ batchOcrFiles.length }}/10 张
              </el-tag>
            </div>
            <div class="header-right">
              <el-button type="primary" link @click="toggleCalibrationMode">
                {{ isCalibrationMode ? '完成校准' : '开始校准' }}
              </el-button>
              <el-button type="danger" link @click="clearOcrResult">
                重新上传
              </el-button>
            </div>
          </div>

          <!-- 验证警告 -->
          <el-alert
            v-if="validation.warnings && validation.warnings.length > 0"
            type="warning"
            :closable="false"
            class="validation-alert"
          >
            <template #title>
              <div v-for="(warning, index) in validation.warnings" :key="index">
                ⚠️ {{ warning }}
              </div>
            </template>
          </el-alert>

          <!-- 验证错误 -->
          <el-alert
            v-if="validation.errors && validation.errors.length > 0"
            type="error"
            :closable="false"
            class="validation-alert"
          >
            <template #title>
              <div v-for="(error, index) in validation.errors" :key="index">
                ❌ {{ error }}
              </div>
            </template>
          </el-alert>

          <!-- 校准模式：可编辑表单 -->
          <div v-show="isCalibrationMode" class="calibration-form">
            <!-- 多发货单时显示分组列表 -->
            <div v-if="groupedItemsByOrder.length > 1 && multiCalibratedData.length > 0" class="multi-order-calibration">
              <el-divider>多发货单校准 ({{ groupedItemsByOrder.length }}个发货单)</el-divider>

              <div
                v-for="(group, groupIndex) in groupedItemsByOrder"
                :key="groupIndex"
                class="order-calibration-section"
              >
                <div class="order-calibration-header">
                  <el-tag type="primary" size="small" effect="dark">
                    发货单 {{ groupIndex + 1 }}
                  </el-tag>
                  <span class="order-no-text">{{ group.deliveryOrderNo }}</span>
                  <el-tag v-if="group.sourceOrderNo" type="info" size="small">
                    订单: {{ group.sourceOrderNo }}
                  </el-tag>
                  <span class="item-count">({{ group.items.length }}个商品)</span>
                </div>

                <!-- 发货单信息编辑表单 -->
                <el-row :gutter="20" style="margin: 8px 0" v-if="multiCalibratedData[groupIndex]">
                  <el-col :span="8">
                    <el-form-item label="客户">
                      <el-input v-model="multiCalibratedData[groupIndex].customer_name" placeholder="客户名称" size="small" />
                    </el-form-item>
                  </el-col>
                  <el-col :span="8">
                    <el-form-item label="联系人">
                      <el-input v-model="multiCalibratedData[groupIndex].contact_person" placeholder="联系人" size="small" />
                    </el-form-item>
                  </el-col>
                  <el-col :span="8">
                    <el-form-item label="电话">
                      <el-input v-model="multiCalibratedData[groupIndex].contact_phone" placeholder="联系电话" size="small" />
                    </el-form-item>
                  </el-col>
                </el-row>
                <el-row :gutter="20" style="margin: 8px 0" v-if="multiCalibratedData[groupIndex]">
                  <el-col :span="8">
                    <el-form-item label="发货日期">
                      <el-date-picker
                        v-model="multiCalibratedData[groupIndex].delivery_date"
                        type="date"
                        placeholder="选择日期"
                        value-format="YYYY-MM-DD"
                        style="width: 100%"
                        size="small"
                      />
                    </el-form-item>
                  </el-col>
                  <el-col :span="8">
                    <el-form-item label="销售">
                      <el-input v-model="multiCalibratedData[groupIndex].sales_person" placeholder="销售人员" size="small" />
                    </el-form-item>
                  </el-col>
                  <el-col :span="8">
                    <el-form-item label="地址">
                      <el-input v-model="multiCalibratedData[groupIndex].detail_address" placeholder="地址" size="small" />
                    </el-form-item>
                  </el-col>
                </el-row>

                <!-- 商品明细编辑表格 -->
                <el-table
                  v-if="multiCalibratedData[groupIndex] && multiCalibratedData[groupIndex].items"
                  :data="multiCalibratedData[groupIndex].items"
                  border
                  size="small"
                  class="grouped-items-table"
                  style="margin-bottom: 16px"
                >
                  <el-table-column type="index" label="序号" width="50" align="center" />
                  <el-table-column prop="goods_name" label="存货名称" min-width="150">
                    <template #default="{ row }">
                      <el-input v-model="row.goods_name" size="small" placeholder="存货名称" />
                    </template>
                  </el-table-column>
                  <el-table-column prop="quantity" label="数量" width="100" align="center">
                    <template #default="{ row }">
                      <el-input v-model="row.quantity" size="small" placeholder="数量" />
                    </template>
                  </el-table-column>
                  <el-table-column prop="pieces" label="件数" width="100" align="center">
                    <template #default="{ row }">
                      <el-input v-model="row.pieces" size="small" placeholder="件数" />
                    </template>
                  </el-table-column>
                  <el-table-column prop="unit_weight" label="单重(kg)" width="100" align="center">
                    <template #default="{ row }">
                      <el-input v-model="row.unit_weight" size="small" placeholder="单重" />
                    </template>
                  </el-table-column>
                  <el-table-column prop="batch_no" label="批号" width="100" align="center">
                    <template #default="{ row }">
                      <el-input v-model="row.batch_no" size="small" placeholder="批号" />
                    </template>
                  </el-table-column>
                  <el-table-column prop="location" label="货位" width="100" align="center">
                    <template #default="{ row }">
                      <el-input v-model="row.location" size="small" placeholder="货位" />
                    </template>
                  </el-table-column>
                </el-table>
              </div>
            </div>

            <!-- 单发货单时显示传统校准表单 -->
            <template v-else>
              <el-divider>发货单信息校准</el-divider>

              <el-row :gutter="20">
                <el-col :span="6">
                  <el-form-item label="发货日期">
                    <el-date-picker
                      v-model="calibratedData.delivery_date"
                      type="date"
                      placeholder="选择日期"
                      value-format="YYYY-MM-DD"
                      style="width: 100%"
                    />
                  </el-form-item>
                </el-col>
                <el-col :span="6">
                  <el-form-item label="发货单号">
                    <el-input v-model="calibratedData.delivery_order_no" placeholder="发货单号" />
                  </el-form-item>
                </el-col>
                <el-col :span="6">
                  <el-form-item label="订单号">
                    <el-input v-model="calibratedData.source_order_no" placeholder="订单号" />
                  </el-form-item>
                </el-col>
                <el-col :span="6">
                  <el-form-item label="销售">
                    <el-input v-model="calibratedData.sales_person" placeholder="销售人员" />
                  </el-form-item>
                </el-col>
              </el-row>

              <el-row :gutter="20">
                <el-col :span="12">
                  <el-form-item label="客户名称">
                    <el-input v-model="calibratedData.customer_name" placeholder="客户名称" />
                  </el-form-item>
                </el-col>
                <el-col :span="12">
                  <el-form-item label="联系人">
                    <el-input v-model="calibratedData.contact_person" placeholder="联系人" />
                  </el-form-item>
                </el-col>
              </el-row>

              <el-row :gutter="20">
                <el-col :span="8">
                  <el-form-item label="联系电话">
                    <el-input v-model="calibratedData.contact_phone" placeholder="联系电话" />
                  </el-form-item>
                </el-col>
                <el-col :span="16">
                  <el-form-item label="详细地址">
                    <el-input v-model="calibratedData.detail_address" placeholder="详细地址" />
                  </el-form-item>
                </el-col>
              </el-row>

              <el-divider>商品明细校准</el-divider>

              <el-table
                :data="calibratedData.items"
                border
                stripe
                :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266' }"
                :cell-style="{ padding: '12px 8px' }"
                class="calibration-items-table"
                style="width: 100%; margin-bottom: 16px"
              >
              <el-table-column type="index" label="序号" width="50" align="center" />
              <el-table-column label="存货名称" min-width="160">
                <template #default="{ $index }">
                  <el-input v-model="calibratedData.items[$index].goods_name" placeholder="请输入存货名称" size="default" />
                </template>
              </el-table-column>
              <el-table-column label="单重(kg)" width="110" align="center">
                <template #default="{ $index }">
                  <el-input-number
                    v-model="calibratedData.items[$index].unit_weight"
                    :min="0"
                    :precision="2"
                    :controls="false"
                    size="default"
                    style="width: 100%"
                    @change="recalculateCalibratedQuantity"
                  />
                </template>
              </el-table-column>
              <el-table-column label="件数" width="90" align="center">
                <template #default="{ $index }">
                  <el-input-number
                    v-model="calibratedData.items[$index].pieces"
                    :min="1"
                    :controls="false"
                    size="default"
                    style="width: 100%"
                    @change="recalculateCalibratedQuantity"
                  />
                </template>
              </el-table-column>
              <el-table-column label="数量" width="90" align="center">
                <template #default="{ $index }">
                  <div class="auto-calc-field">
                    {{ (calibratedData.items[$index].quantity || 0).toFixed(0) }}
                  </div>
                </template>
              </el-table-column>
              <el-table-column label="批号" width="100" align="center">
                <template #default="{ $index }">
                  <el-input v-model="calibratedData.items[$index].batch_no" placeholder="批号" size="default" />
                </template>
              </el-table-column>
              <el-table-column label="货位" width="100" align="center">
                <template #default="{ $index }">
                  <el-input v-model="calibratedData.items[$index].location" placeholder="货位" size="default" />
                </template>
              </el-table-column>
              <el-table-column label="操作" width="80" align="center" fixed="right">
                <template #default="{ $index }">
                  <el-button type="danger" link size="default" @click="removeCalibratedItem($index)">
                    <el-icon><Delete /></el-icon>
                  </el-button>
                </template>
              </el-table-column>
            </el-table>

            <el-button type="primary" link @click="addCalibratedItem">
              <el-icon><Plus /></el-icon> 添加商品
            </el-button>
          </template>
          </div>

          <!-- 查看模式：只读展示 -->
          <div v-show="!isCalibrationMode" class="result-data">
            <div class="data-section">
              <h5>发货单信息</h5>
              <el-descriptions :column="2" border>
                <el-descriptions-item label="发货日期">
                  {{ currentOcrResult.delivery_order?.delivery_date || '-' }}
                </el-descriptions-item>
                <!-- 单张图片时显示单个发货单号 -->
                <el-descriptions-item v-if="batchOcrResults.length <= 1" label="发货单号">
                  {{ formatOrderNo(currentOcrResult.delivery_order?.delivery_order_no) }}
                </el-descriptions-item>
                <!-- 多张图片时显示所有发货单号 -->
                <el-descriptions-item v-else label="发货单号" :span="2">
                  <div class="multi-order-numbers">
                    <el-tag
                      v-for="(result, index) in batchOcrResults"
                      :key="index"
                      type="primary"
                      size="small"
                      class="order-number-tag"
                    >
                      {{ formatOrderNo(result.recognition_result?.delivery_order?.delivery_order_no) }}
                    </el-tag>
                  </div>
                </el-descriptions-item>
                <!-- 单张图片时显示单个订单号 -->
                <el-descriptions-item v-if="batchOcrResults.length <= 1" label="订单号">
                  {{ currentOcrResult.delivery_order?.source_order_no || '-' }}
                </el-descriptions-item>
                <!-- 多张图片时显示所有订单号 -->
                <el-descriptions-item v-else label="订单号" :span="2">
                  <div class="multi-order-numbers">
                    <el-tag
                      v-for="(result, index) in batchOcrResults"
                      :key="index"
                      type="info"
                      size="small"
                      class="order-number-tag"
                    >
                      {{ result.recognition_result?.delivery_order?.source_order_no || '-' }}
                    </el-tag>
                  </div>
                </el-descriptions-item>
                <el-descriptions-item label="销售">
                  {{ currentOcrResult.delivery_order?.sales_person || '-' }}
                </el-descriptions-item>
                <el-descriptions-item label="客户名称">
                  {{ currentOcrResult.delivery_order?.customer_name || '-' }}
                </el-descriptions-item>
                <el-descriptions-item label="联系人">
                  {{ currentOcrResult.delivery_order?.contact_person || '-' }}
                </el-descriptions-item>
                <el-descriptions-item label="联系电话">
                  {{ currentOcrResult.delivery_order?.contact_phone || '-' }}
                </el-descriptions-item>
                <el-descriptions-item label="详细地址" :span="2">
                  {{ currentOcrResult.delivery_order?.detail_address || '-' }}
                </el-descriptions-item>
              </el-descriptions>
            </div>

            <!-- 批次识别信息汇总 -->
            <div v-if="batchOcrResults.length > 1" class="batch-info-section">
              <el-divider>批次识别信息汇总 ({{ batchOcrResults.length }}张图片)</el-divider>
              <el-alert
                :title="`已识别 ${batchOcrResults.length} 张图片，共 ${currentOcrResult.items?.length || 0} 个商品明细`"
                type="info"
                :closable="false"
                class="batch-summary-alert"
              />
            </div>

            <!-- 按发货单号分组的商品明细 -->
            <div v-if="groupedItemsByOrder && groupedItemsByOrder.length > 0" class="data-section">
              <h5>商品明细 ({{ currentOcrResult.items?.length || 0 }}项)</h5>

              <!-- 汇总信息：显示所有发货单号和订单号 -->
              <el-descriptions :column="2" border size="small" style="margin-bottom: 16px" v-if="groupedItemsByOrder.length > 1">
                <el-descriptions-item label="发货单号">
                  <div class="multi-order-tags">
                    <el-tag
                      v-for="(group, idx) in groupedItemsByOrder"
                      :key="idx"
                      type="primary"
                      size="small"
                      style="margin-right: 8px; margin-bottom: 4px"
                    >
                      {{ group.deliveryOrderNo }}
                    </el-tag>
                  </div>
                </el-descriptions-item>
                <el-descriptions-item label="订单号">
                  <div class="multi-order-tags">
                    <el-tag
                      v-for="(group, idx) in groupedItemsByOrder"
                      :key="idx"
                      type="info"
                      size="small"
                      style="margin-right: 8px; margin-bottom: 4px"
                    >
                      {{ group.sourceOrderNo || '-' }}
                    </el-tag>
                  </div>
                </el-descriptions-item>
              </el-descriptions>

              <!-- 分组显示每个发货单的商品 -->
              <div
                v-for="(group, groupIndex) in groupedItemsByOrder"
                :key="groupIndex"
                class="order-group-section"
                :class="{ 'multi-group': groupedItemsByOrder.length > 1 }"
              >
                <div class="order-group-header">
                  <el-tag type="primary" size="small" effect="dark">
                    发货单 {{ groupIndex + 1 }}
                  </el-tag>
                  <span class="order-no-text">{{ group.deliveryOrderNo }}</span>
                  <el-tag v-if="group.sourceOrderNo" type="info" size="small" style="margin-left: 8px">
                    订单: {{ group.sourceOrderNo }}
                  </el-tag>
                  <span class="item-count">({{ group.items.length }}个商品)</span>
                </div>

                <!-- 发货单详细信息 -->
                <el-descriptions :column="3" size="small" border style="margin: 8px 0">
                  <el-descriptions-item label="客户">{{ group.customerName || '-' }}</el-descriptions-item>
                  <el-descriptions-item label="联系人">{{ group.contactPerson || '-' }}</el-descriptions-item>
                  <el-descriptions-item label="电话">{{ group.contactPhone || '-' }}</el-descriptions-item>
                  <el-descriptions-item label="发货日期">{{ group.deliveryDate || '-' }}</el-descriptions-item>
                  <el-descriptions-item label="销售">{{ group.salesPerson || '-' }}</el-descriptions-item>
                  <el-descriptions-item label="地址" :span="3">{{ group.detailAddress || '-' }}</el-descriptions-item>
                </el-descriptions>

                <el-table :data="group.items" border size="small" class="grouped-items-table">
                  <el-table-column type="index" label="序号" width="50" align="center" />
                  <el-table-column prop="goods_name" label="存货名称" min-width="150" />
                  <el-table-column prop="quantity" label="数量" width="80" align="center" />
                  <el-table-column prop="pieces" label="件数" width="80" align="center" />
                  <el-table-column prop="unit_weight" label="单重(kg)" width="100" align="center" />
                  <el-table-column prop="batch_no" label="批号" width="100" align="center" />
                  <el-table-column prop="location" label="货位" width="100" align="center" />
                </el-table>
              </div>
            </div>

            <!-- 上传成功提示和下一步操作 -->
            <div v-if="currentOcrResult && !isRecognizing" class="upload-success-section">
              <el-alert
                :title="uploadSuccessMessage"
                type="success"
                :closable="false"
                show-icon
                class="upload-success-alert"
              />
              <div class="next-step-actions">
                <el-button
                  type="primary"
                  size="large"
                  @click="confirmOcrAndFill"
                  :disabled="!validation.valid && !isCalibrationMode"
                  class="next-step-btn"
                >
                  <el-icon><EditPen /></el-icon>
                  {{ isCalibrationMode ? '确认并编辑信息' : '下一步：编辑信息' }}
                </el-button>
                <el-button
                  v-if="needsCalibration"
                  type="warning"
                  size="large"
                  @click="toggleCalibrationMode"
                  class="calibrate-btn"
                >
                  <el-icon><Edit /></el-icon>
                  {{ isCalibrationMode ? '完成校准' : '先校准信息' }}
                </el-button>
                <el-button
                  v-if="batchOcrFiles.length < 10"
                  type="info"
                  size="large"
                  @click="continueUploadMore"
                  class="continue-upload-btn"
                >
                  <el-icon><Plus /></el-icon>
                  继续上传 ({{ batchOcrFiles.length }}/10)
                </el-button>
              </div>
            </div>
          </div>
        </div>

        <!-- 上传进度 -->
        <div v-if="uploadProgress > 0 && uploadProgress < 100" class="upload-progress">
          <el-progress :percentage="uploadProgress" :status="uploadProgress === 100 ? 'success' : ''" />
          <p class="progress-text">正在上传图片...</p>
        </div>

        <!-- 识别中状态 -->
        <div v-if="isRecognizing" class="recognizing-status">
          <el-icon class="loading-icon"><Loading /></el-icon>
          <p>OCR识别中，请稍候...</p>
          <p class="sub-text">正在提取发货单关键信息</p>
        </div>
      </div>

      <template #footer>
        <div class="dialog-footer">
          <el-button @click="uploadDialogVisible = false">取消</el-button>
          <el-button
            v-if="currentOcrResult"
            type="primary"
            @click="confirmOcrAndFill"
            :disabled="!validation.valid && !isCalibrationMode"
          >
            {{ isCalibrationMode ? '确认并填充' : '直接填充到表单' }}
          </el-button>
        </div>
      </template>
    </el-dialog>

    <!-- OCR 草稿恢复对话框 -->
    <el-dialog
      v-model="showOcrDraftDialog"
      title="检测到未完成编辑的数据"
      width="420px"
      :close-on-click-modal="false"
      :close-on-press-escape="false"
      :show-close="false"
      class="ocr-draft-dialog"
      align-center
    >
      <div class="draft-dialog-content">
        <div class="draft-icon">
          <el-icon :size="48" color="#e6a23c"><Document /></el-icon>
        </div>
        <div class="draft-message">
          <p class="main-text">检测到您有未完成编辑的发货单识别数据</p>
          <p class="sub-text">是否继续编辑？</p>
        </div>
        <div class="draft-info" v-if="ocrDraftData">
          <el-descriptions :column="1" size="small" border>
            <el-descriptions-item label="客户名称">
              {{ ocrDraftData.ocrResult.delivery_order?.customer_name || '未知客户' }}
            </el-descriptions-item>
            <el-descriptions-item label="发货单号">
              {{ formatOrderNo(ocrDraftData.ocrResult.delivery_order?.delivery_order_no) }}
            </el-descriptions-item>
            <el-descriptions-item label="识别时间">
              {{ new Date(ocrDraftData.timestamp).toLocaleString() }}
            </el-descriptions-item>
            <el-descriptions-item label="商品数量">
              {{ ocrDraftData.ocrResult.items?.length || 0 }} 项
            </el-descriptions-item>
          </el-descriptions>
        </div>
      </div>
      <template #footer>
        <div class="draft-dialog-footer">
          <el-button @click="restartOcrUpload" size="large">
            <el-icon><Delete /></el-icon>
            重新上传
          </el-button>
          <el-button type="primary" @click="continueOcrDraft" size="large" :icon="Edit">
            继续编辑
          </el-button>
        </div>
      </template>
    </el-dialog>

  </div>

  <!-- 图片预览弹窗 -->
  <div v-if="imagePreviewVisible" class="image-preview-overlay" @click.self="closeImagePreview" @keydown.esc="closeImagePreview">
    <div class="image-preview-container" :style="{ transform: `scale(${previewScale})` }">
      <img :src="previewImageUrl" alt="预览图片" class="preview-image" />
    </div>

    <div class="image-preview-controls">
      <div class="preview-scale-info">
        当前缩放: {{ Math.round(previewScale * 100) }}%
      </div>
      <div class="preview-buttons">
        <el-button size="small" @click="zoomPreview(-0.2)">
          <el-icon><ZoomOut /></el-icon>
        </el-button>
        <el-button size="small" @click="resetPreviewScale">100%</el-button>
        <el-button size="small" @click="zoomPreview(0.2)">
          <el-icon><ZoomIn /></el-icon>
        </el-button>
        <el-button size="small" type="primary" @click="openScaleSelector">
          自定义比例
        </el-button>
        <el-button size="small" type="danger" @click="closeImagePreview">
          关闭
        </el-button>
      </div>
    </div>

    <!-- 自定义比例选择器 -->
    <div v-if="showScaleSelector" class="scale-selector-popover">
      <div class="scale-selector-title">选择缩放比例</div>
      <div class="scale-options">
        <el-button
          v-for="scale in [0.5, 0.75, 1, 1.25, 1.5, 2, 2.5, 3]"
          :key="scale"
          :type="previewScale === scale ? 'primary' : 'default'"
          size="small"
          @click="setScale(scale)"
        >
          {{ Math.round(scale * 100) }}%
        </el-button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh, Edit, UploadFilled, Camera, EditPen, Loading, Upload, Document, Delete, Plus, Van, ArrowDown, ZoomIn, ZoomOut } from '@element-plus/icons-vue'
import { regionData, codeToText } from 'element-china-area-data'
import axios from 'axios'
import { formatOrderNo } from '../utils/orderNo.js'
import { getUnitDisplayName } from '../composables/useUnits.js'
import { calculateTieredFee, getCalculationValue } from '../composables/useTieredPricing.js'
import { useUnitManager } from '../composables/useUnitManager.js'
import { useOtherFeeRulesV2, getPricingTypeText } from '../composables/useOtherFeeRulesV2.js'
import { calculateFreight as calculateFreightV4 } from '../composables/usePricingCalculator.js'
import {
  isValidRegionCode,
  getRegionCodeByName,
  getRegionCodesByName,
  isRegionCodeMatchAny,
  convertNamesToCodes,
  parseAddress,
  getRegionCodesFromAddress
} from '@/utils/regionCodeUtils.js'

const router = useRouter()

const loading = ref(false)
const submitLoading = ref(false)
const dialogVisible = ref(false)
const uploadDialogVisible = ref(false)
const dialogTitle = ref('新增发货单')
const formRef = ref(null)
const isEdit = ref(false)
const currentId = ref(null)
const isMobile = ref(false)

// OCR相关变量
const uploadRef = ref(null)
const uploadFileList = ref([])
const uploadProgress = ref(0)
const isRecognizing = ref(false)
const currentOcrResult = ref(null)
const validation = ref({ valid: true, errors: [], warnings: [], calibration_fields: [] })
const isCalibrationMode = ref(false)
const uploadSuccessMessage = ref('图片上传成功，请点击下一步继续编辑信息')  // 上传成功提示消息

// 单个发货单的校准数据
const calibratedData = reactive({
  delivery_date: '',
  delivery_order_no: '',
  source_order_no: '',
  sales_person: '',
  customer_name: '',
  contact_person: '',
  contact_phone: '',
  detail_address: '',
  items: []
})

// 多个发货单的校准数据（按发货单号分组）
const multiCalibratedData = ref([])

// 当前选中的发货单索引（用于多发货单校准）
const currentOrderIndex = ref(0)

// 多图批量识别相关
const batchOcrResults = ref([])  // 存储多张图片的识别结果
const batchOcrFiles = ref([])    // 存储已识别的文件列表
const isBatchProcessing = ref(false)  // 是否正在批量处理

// 按发货单号分组的商品明细
const groupedItemsByOrder = computed(() => {
  if (!batchOcrResults.value || batchOcrResults.value.length === 0) return []

  // 使用Map按发货单号分组
  const groups = new Map()

  batchOcrResults.value.forEach((batchResult, index) => {
    const deliveryOrder = batchResult.recognition_result?.delivery_order || {}
    const items = batchResult.recognition_result?.items || []
    const deliveryOrderNo = deliveryOrder.delivery_order_no || `未识别单号_${index + 1}`

    if (!groups.has(deliveryOrderNo)) {
      groups.set(deliveryOrderNo, {
        deliveryOrderNo: deliveryOrderNo,
        sourceOrderNo: deliveryOrder.source_order_no || '',
        customerName: deliveryOrder.customer_name || '',
        contactPerson: deliveryOrder.contact_person || '',
        contactPhone: deliveryOrder.contact_phone || '',
        detailAddress: deliveryOrder.detail_address || '',
        deliveryDate: deliveryOrder.delivery_date || '',
        salesPerson: deliveryOrder.sales_person || '',
        fileNames: [],
        items: [],
        indices: []
      })
    }

    const group = groups.get(deliveryOrderNo)
    group.fileNames.push(batchResult.file?.name || `图片${index + 1}`)
    group.indices.push(index)

    // 为每个商品添加来源信息
    const itemsWithSource = items.map(item => ({
      ...item,
      _sourceOrderNo: deliveryOrderNo,
      _sourceFileName: batchResult.file?.name || ''
    }))
    group.items.push(...itemsWithSource)
  })

  return Array.from(groups.values())
})

// OCR 未完成编辑数据管理
const OCR_DRAFT_KEY = 'ocr_draft_data'
const OCR_DRAFT_EXPIRY = 24 * 60 * 60 * 1000  // 24小时过期时间
const showOcrDraftDialog = ref(false)  // 是否显示草稿恢复对话框
const ocrDraftData = ref(null)  // 暂存的草稿数据

// 图片预览相关
const imagePreviewVisible = ref(false)
const previewImageUrl = ref('')
const previewScale = ref(1)
const preferredImageScale = ref(Number(localStorage.getItem('ocr_image_scale') || '1'))

const openImagePreview = (url) => {
  previewImageUrl.value = url
  previewScale.value = preferredImageScale.value
  imagePreviewVisible.value = true
}

const closeImagePreview = () => {
  imagePreviewVisible.value = false
  previewImageUrl.value = ''
  previewScale.value = 1
}

const zoomPreview = (delta) => {
  const newScale = Math.min(3, Math.max(0.5, previewScale.value + delta))
  previewScale.value = Number(newScale.toFixed(1))
  preferredImageScale.value = previewScale.value
  localStorage.setItem('ocr_image_scale', String(previewScale.value))
}

const resetPreviewScale = () => {
  previewScale.value = 1
  preferredImageScale.value = 1
  localStorage.setItem('ocr_image_scale', '1')
}

const showScaleSelector = ref(false)

const openScaleSelector = () => {
  showScaleSelector.value = true
}

const setScale = (scale) => {
  previewScale.value = scale
  preferredImageScale.value = scale
  localStorage.setItem('ocr_image_scale', String(scale))
  showScaleSelector.value = false
}

const getFilePreviewUrl = (file) => {
  if (!file) return ''
  // 优先使用服务器返回的 URL
  if (file.url) return file.url
  if (file.thumbUrl) return file.thumbUrl
  // 对于 Element Plus 的 file 对象，使用 raw 属性创建 blob URL
  if (file.raw instanceof File) {
    return URL.createObjectURL(file.raw)
  }
  // 对于直接传入的 File 对象
  if (file instanceof File) {
    return URL.createObjectURL(file)
  }
  if (typeof file === 'string') return file
  return ''
}



// 单位管理
const { autoFixUnits, getUnitInfo, getUnitsByCategory } = useUnitManager()

const orders = ref([])
const provinces = ref([])
const cities = ref([])
const districts = ref([])
const vehicleTypes = ref([])
const customers = ref([])
const customerLoading = ref(false)
const employees = ref([])

// 使用V2其他费用规则
const { rules: otherFeeRulesV2, loadRules: loadOtherFeeRulesV2 } = useOtherFeeRulesV2()

// 生成费用规则选项列表（费用类型—区域配置）
const feeRuleOptions = computed(() => {
  const options = []
  otherFeeRulesV2.value.forEach(rule => {
    if (rule.region_configs && rule.region_configs.length > 0) {
      rule.region_configs.forEach((config, idx) => {
        // 优先使用区域配置的自定义名称（name字段）
        const regionText = config.name || `区域配置 ${idx + 1}`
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

// 根据 fee_rule_key 获取显示标签
const getFeeRuleLabel = (feeRuleKey) => {
  if (!feeRuleKey) return ''
  const option = feeRuleOptions.value.find(opt => opt.key === feeRuleKey)
  return option?.label || feeRuleKey
}

// 单位相关
const unitCategories = ref([
  {
    code: 'quantity',
    name: '数量单位',
    units: [
      { code: '件', name: '件' },
      { code: '个', name: '个' },
      { code: '箱', name: '箱' },
      { code: '托', name: '托' },
      { code: '包', name: '包' },
      { code: '卷', name: '卷' },
      { code: '桶', name: '桶' },
      { code: '瓶', name: '瓶' },
      { code: '袋', name: '袋' }
    ]
  },
  {
    code: 'weight',
    name: '重量单位',
    units: [
      { code: 'kg', name: 'kg' },
      { code: 'g', name: 'g' },
      { code: 't', name: '吨' }
    ]
  },
  {
    code: 'length',
    name: '长度单位',
    units: [
      { code: 'm', name: '米' },
      { code: 'cm', name: '厘米' },
      { code: 'mm', name: '毫米' }
    ]
  },
  {
    code: 'volume',
    name: '体积单位',
    units: [
      { code: 'm³', name: '立方米' },
      { code: 'L', name: '升' },
      { code: 'mL', name: '毫升' }
    ]
  }
])

const availableUnits = computed(() => {
  const units = []
  unitCategories.value.forEach(cat => {
    units.push(...cat.units)
  })
  return units
})

// 批量操作相关
const selectAllItems = ref(false)
const selectedItems = ref([])
const batchUnit = ref('')

const searchForm = reactive({
  keyword: '',
  order_no: '',
  source_order_no: '',
  customer_name: '',
  sales_person: '',
  vehicle_type_id: '',
  regionFilter: [],
  contact_name: '',
  contact_phone: '',
  dateRange: []
})

const quickDateOptions = [
  { label: '本月', value: 'month' },
  { label: '本季度', value: 'quarter' },
  { label: '半年', value: 'half-year' },
  { label: '本年', value: 'year' }
]

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0
})

const form = reactive({
  customer_id: '',
  customer_name: '',
  customer_department_id: '',
  department: '',
  delivery_date: '',
  delivery_order_no: '',
  sales_person: '',
  sales_person_id: '',
  source_order_no: '',
  customer_contact: '',
  province: '',
  province_code: '',
  city: '',
  city_code: '',
  district: '',
  district_code: '',
  detail_address: '',
  contact_name: '',
  contact_phone: '',
  total_quantity: 0,
  total_weight: 0,
  freight_amount: 0,
  packaging_fee: 0,
  insurance_fee: 0,
  upstairs_fee: 0,
  remark: '',
  items: [],
  special_vehicle_type_id: null, // 默认不选择，等车型数据加载后再设置
  other_fees: []
})

const customerDepartments = ref([])

const otherFees = ref([])

// 运费计算详情
const freightCalculationDetail = reactive({
  matchedRule: null,
  matchedTier: null,
  calculationSteps: [],
  isCalculating: false,
  isExpanded: false // 默认折叠
})

const uploadHeaders = computed(() => {
  const token = localStorage.getItem('token')
  return {
    Authorization: `Bearer ${token}`
  }
})

// OCR相关计算属性
const confidenceType = computed(() => {
  if (!currentOcrResult.value) return 'info'
  const confidence = currentOcrResult.value.confidence
  if (confidence >= 0.9) return 'success'
  if (confidence >= 0.75) return 'warning'
  return 'danger'
})

const needsCalibration = computed(() => {
  return validation.value.needs_calibration || validation.value.calibration_fields?.length > 0
})

const rules = {
  customer_id: [{ required: true, message: '请选择客户', trigger: 'change' }],
  delivery_date: [{ required: true, message: '请选择发货日期', trigger: 'change' }],
  delivery_order_no: [
    { required: true, message: '请输入发货单号', trigger: 'blur' },
    { 
      validator: async (rule, value, callback) => {
        if (!value) {
          callback()
          return
        }
        const result = await validateOrderNoUnique(value, isEdit.value ? currentId.value : null)
        if (result.exists) {
          callback(new Error(`该单号已存在，不允许重复录入。请检查单号或联系管理员。`))
        } else {
          callback()
        }
      },
      trigger: 'blur'
    }
  ]
}

// 从 localStorage 获取发货单列表
const getOrdersFromStorage = () => {
  const stored = localStorage.getItem('deliveryOrders')
  if (stored) {
    return JSON.parse(stored)
  }
  return []
}

// 检查单号是否已存在（支持排除指定ID，用于编辑场景）
const checkOrderNoExists = (orderNo, excludeId = null) => {
  if (!orderNo || orderNo.trim() === '') {
    return { exists: false, order: null }
  }
  
  const orders = getOrdersFromStorage()
  const existingOrder = orders.find(o => {
    const no = o.order_no || o.delivery_order_no
    // 单号匹配（不区分大小写）且不是当前编辑的记录
    return no && no.toLowerCase() === orderNo.toLowerCase() && o.id !== excludeId
  })
  
  return {
    exists: !!existingOrder,
    order: existingOrder
  }
}

// 验证单号唯一性（返回Promise，用于异步校验）
const validateOrderNoUnique = async (orderNo, excludeId = null) => {
  // 1. 先进行本地校验
  const localResult = checkOrderNoExists(orderNo, excludeId)
  if (localResult.exists) {
    return localResult
  }
  
  // 2. 后端 API 校验（双重验证）
  try {
    const response = await axios.get('/api/check-order-no', {
      params: {
        order_no: orderNo,
        exclude_id: excludeId
      }
    })
    return { exists: false, order: null }
  } catch (error) {
    if (error.response?.status === 409 || error.response?.data?.exists) {
      return { 
        exists: true, 
        order: error.response?.data?.data?.existing_order || null 
      }
    }
    // API 调用失败时，以本地校验为准
    return localResult
  }
}

// 保存发货单到 localStorage
const saveOrdersToStorage = (data) => {
  localStorage.setItem('deliveryOrders', JSON.stringify(data))
}

// 获取发货单列表 - 优先从后端 API 获取，失败时回退到 localStorage
// 计算订单实际重量：有 items 时优先从 items 重算（items.quantity 本身就是总重量kg）
// 无 items 时才用 order.total_weight（兼容历史脏数据）
const getOrderTotalWeight = (order) => {
  // 1. 有 items 明细：优先从 items 重新计算（避免依赖 total_weight 脏数据）
  if (order?.items && order.items.length > 0) {
    // 第一层：sum(item.quantity) — quantity 字段本身就是总重量
    let calc = order.items.reduce((s, it) => s + (parseFloat(it.quantity) || 0), 0)
    if (calc > 0) return calc
    // 第二层：sum(item.total_weight)
    calc = order.items.reduce((s, it) => s + (parseFloat(it.total_weight) || 0), 0)
    if (calc > 0) return calc
    // 第三层：unit_weight × pieces（兼容性兜底）
    calc = order.items.reduce((s, it) => {
      const uw = parseFloat(it.unit_weight) || 0
      const pc = parseInt(it.pieces) || 0
      return s + uw * pc
    }, 0)
    if (calc > 0) return calc
  }
  // 2. 没有 items 或都为0：fallback 到 order.total_weight
  const w = parseFloat(order?.total_weight) || 0
  return w
}

const fetchOrders = async (noCache = false) => {
  loading.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 200))

    let allOrders = []
    try {
      // 先尝试从后端获取（每页最大 100 条，前端再做筛选和分页）
      const response = await axios.get('/api/delivery-orders', {
        params: { page: 1, per_page: 100, ...(noCache ? { nocache: 1 } : {}) }
      })
      if (response.data?.success) {
        allOrders = response.data.data?.items || []
      } else {
        // 后端返回业务错误，回退到本地存储
        allOrders = getOrdersFromStorage()
      }
    } catch (apiError) {
      console.warn('后端发货单列表获取失败，回退到本地存储:', apiError.message)
      allOrders = getOrdersFromStorage()
    }

    // 根据搜索条件筛选（保持原有前端筛选逻辑）
    if (searchForm.keyword) {
      const keyword = searchForm.keyword.toLowerCase()
      allOrders = allOrders.filter(order =>
        (order.order_no && order.order_no.toLowerCase().includes(keyword)) ||
        (order.source_order_no && order.source_order_no.toLowerCase().includes(keyword)) ||
        (order.customer_name && order.customer_name.toLowerCase().includes(keyword))
      )
    }

    if (searchForm.order_no) {
      const keyword = searchForm.order_no.toLowerCase()
      allOrders = allOrders.filter(order =>
        order.order_no && order.order_no.toLowerCase().includes(keyword)
      )
    }

    if (searchForm.source_order_no) {
      const keyword = searchForm.source_order_no.toLowerCase()
      allOrders = allOrders.filter(order =>
        order.source_order_no && order.source_order_no.toLowerCase().includes(keyword)
      )
    }

    if (searchForm.customer_name) {
      allOrders = allOrders.filter(order =>
        order.customer_name && order.customer_name.includes(searchForm.customer_name)
      )
    }

    if (searchForm.sales_person) {
      allOrders = allOrders.filter(order =>
        order.sales_person === searchForm.sales_person
      )
    }

    if (searchForm.regionFilter && searchForm.regionFilter.length > 0) {
      const [provinceCode, cityCode, districtCode] = searchForm.regionFilter
      allOrders = allOrders.filter(order => {
        const province = order.province || ''
        const city = order.city || ''
        const district = order.district || ''
        if (provinceCode && province !== codeToText[provinceCode]) return false
        if (cityCode && city !== codeToText[cityCode]) return false
        if (districtCode && district !== codeToText[districtCode]) return false
        return true
      })
    }

    if (searchForm.contact_name) {
      const keyword = searchForm.contact_name.toLowerCase()
      allOrders = allOrders.filter(order =>
        order.contact_name && order.contact_name.toLowerCase().includes(keyword)
      )
    }

    if (searchForm.contact_phone) {
      const keyword = searchForm.contact_phone
      allOrders = allOrders.filter(order =>
        order.contact_phone && order.contact_phone.includes(keyword)
      )
    }

    if (searchForm.dateRange && searchForm.dateRange.length === 2) {
      const dateFrom = new Date(searchForm.dateRange[0])
      const dateTo = new Date(searchForm.dateRange[1])
      dateTo.setHours(23, 59, 59, 999)
      allOrders = allOrders.filter(order => {
        if (!order.delivery_date) return false
        const orderDate = new Date(order.delivery_date)
        return orderDate >= dateFrom && orderDate <= dateTo
      })
    }

    if (searchForm.vehicle_type_id) {
      const vehicleTypeId = String(searchForm.vehicle_type_id)
      allOrders = allOrders.filter(order => {
        const orderVehicleTypeId = order.vehicle_type_id
          ? String(order.vehicle_type_id)
          : (order.special_vehicle_type_id ? String(order.special_vehicle_type_id) : null)
        return orderVehicleTypeId === vehicleTypeId
      })
    }

    // 分页处理
    const start = (pagination.page - 1) * pagination.pageSize
    const end = start + pagination.pageSize
    orders.value = allOrders.slice(start, end)
    pagination.total = allOrders.length

  } catch (error) {
    console.error('获取发货单列表失败:', error)
    orders.value = []
    pagination.total = 0
  } finally {
    loading.value = false
  }
}

// 客户管理模块已移除，客户信息改为手动输入
// const fetchCustomers = async () => {
//   try {
//     const res = await axios.get('/api/customers', { params: { per_page: 1000 } })
//     if (res.data.success) {
//       customers.value = res.data.data.data
//     }
//   } catch (error) {
//     console.error('获取客户失败', error)
//   }
// }

// 获取省份列表 - 使用前端数据
const fetchProvinces = () => {
  try {
    provinces.value = regionData.map(province => ({
      code: province.value,
      name: province.label
    }))
    console.log('省份数据加载完成:', provinces.value.length, '条')
  } catch (error) {
    console.error('加载省份数据失败:', error)
    ElMessage.error('加载省份数据失败')
  }
}

// 获取城市列表 - 使用前端数据
const fetchCities = (provinceCode) => {
  try {
    const province = regionData.find(p => p.value === provinceCode)
    cities.value = province?.children?.map(city => ({
      code: city.value,
      name: city.label
    })) || []
    console.log('城市数据加载完成:', cities.value.length, '条')
  } catch (error) {
    console.error('加载城市数据失败:', error)
    ElMessage.error('加载城市数据失败')
  }
}

// 获取区县列表 - 使用前端数据
const fetchDistricts = (cityCode) => {
  try {
    for (const province of regionData) {
      const city = province.children?.find(c => c.value === cityCode)
      if (city) {
        districts.value = city.children?.map(district => ({
          code: district.value,
          name: district.label
        })) || []
        console.log('区县数据加载完成:', districts.value.length, '条')
        return
      }
    }
    districts.value = []
  } catch (error) {
    console.error('加载区县数据失败:', error)
    ElMessage.error('加载区县数据失败')
  }
}

// 从 localStorage 获取车型列表
const getVehicleTypesFromStorage = () => {
  const stored = localStorage.getItem('vehicleTypes')
  if (stored) {
    const types = JSON.parse(stored)
    // 保持车型ID原始类型（兼容数字ID和UUID字符串）
    return types.map(type => ({
      ...type,
      id: type.id
    }))
  }
  // 默认车型数据（使用与后端一致的UUID）
  const defaultVehicleTypes = [
    { id: 'e6353e70-bc6b-4eef-92f7-fe0510c0eb58', name: '常温车', code: 'VT_NORMAL', description: '普通常温运输车辆', is_active: true },
    { id: '4f04b8d1-ac40-4b8b-b840-04b9b5a54bab', name: '4.2米厢式', code: '4.2X', description: '4.2米厢式货车', is_active: true }
  ]
  localStorage.setItem('vehicleTypes', JSON.stringify(defaultVehicleTypes))
  return defaultVehicleTypes
}

// 获取车型列表（优先从后端 API 加载，失败回退到 localStorage）
const fetchVehicleTypes = async () => {
  try {
    const res = await axios.get('/api/vehicle-types')
    if (res.data?.success) {
      vehicleTypes.value = Array.isArray(res.data.data) ? res.data.data : []
      console.log('从后端 API 加载车型:', vehicleTypes.value.length, '条')
      return
    }
  } catch (apiError) {
    console.warn('后端车型列表获取失败，回退到 localStorage:', apiError.message)
  }
  vehicleTypes.value = getVehicleTypesFromStorage()
  console.log('从 localStorage 加载车型:', vehicleTypes.value.length, '条')
}

// 根据车型ID获取车型名称
const getVehicleTypeName = (typeId) => {
  if (!typeId) return ''
  const type = vehicleTypes.value.find(t => String(t.id) === String(typeId))
  return type ? type.name : ''
}

// 获取计费类型标签
const getPricingTypeLabel = (pricingType) => {
  const typeMap = {
    'fixed_price': '固定价格',
    'unit_price': '按重量单价',
    'weight_based': '按重量计费',
    'tiered_price': '阶梯计费',
    'tiered': '阶梯计费'
  }
  return typeMap[pricingType] || pricingType
}

// 从 localStorage 获取客户列表
const getCustomersFromStorage = () => {
  try {
    const stored = localStorage.getItem('customers')
    if (stored) {
      const parsed = JSON.parse(stored)
      if (Array.isArray(parsed)) {
        console.log('从 localStorage 读取客户数据:', parsed.length, '条')
        return parsed
      }
    }
  } catch (error) {
    console.error('读取客户数据失败:', error)
  }
  
  // 如果没有数据或读取失败，返回空数组
  return []
}

// 从 localStorage 获取员工列表（销售人员）
const getEmployeesFromStorage = () => {
  const stored = localStorage.getItem('employees')
  if (stored) {
    const employees = JSON.parse(stored)
    // 只返回在职员工
    return employees
      .filter(emp => emp.status === 'active')
      .map(emp => ({ id: emp.id, name: emp.name }))
  }
  return []
}

// 搜索客户（优先从后端 API 加载，失败回退到 localStorage）
const searchCustomers = async (query) => {
  customerLoading.value = true
  try {
    let allCustomers = []
    try {
      const res = await axios.get('/api/customers', {
        params: { keyword: query || undefined, per_page: 1000 }
      })
      if (res.data?.success) {
        const paginated = res.data.data
        allCustomers = Array.isArray(paginated) ? paginated : (paginated?.data || [])
        // 统一字段名兼容（后端返回 customer_name，部分旧数据使用 name）
        allCustomers = allCustomers.map(c => ({
          ...c,
          customer_name: c.customer_name || c.name || '',
          contact_person: c.contact_person || c.contact_name || '',
        }))
        console.log('从后端 API 加载的客户:', allCustomers.length, '条')
      }
    } catch (apiError) {
      console.warn('后端客户列表获取失败，回退到 localStorage:', apiError.message)
    }

    if (allCustomers.length === 0) {
      allCustomers = getCustomersFromStorage()
      console.log('从 localStorage 加载的客户:', allCustomers.length, '条')
    }

    const keyword = (query || '').toLowerCase()
    if (!keyword) {
      customers.value = allCustomers
    } else {
      customers.value = allCustomers.filter(c =>
        (c.customer_name || '').toLowerCase().includes(keyword) ||
        (c.contact_person || '').toLowerCase().includes(keyword)
      )
    }
    console.log('设置customers数组:', customers.value.length, '条')
  } catch (error) {
    console.error('搜索客户失败:', error)
  } finally {
    customerLoading.value = false
  }
}

// 加载销售人员列表
const loadEmployees = async () => {
  try {
    await new Promise(resolve => setTimeout(resolve, 100))
    employees.value = getEmployeesFromStorage()
  } catch (error) {
    console.error('加载销售人员失败:', error)
  }
}

// 销售人员变更
const handleSalesPersonChange = (employeeId) => {
  if (employeeId) {
    const employee = employees.value.find(emp => emp.id === employeeId)
    if (employee) {
      form.sales_person = employee.name
    }
  } else {
    form.sales_person = ''
  }
}

// 客户选择变化
const handleCustomerChange = async (customerId) => {
  if (!customerId) {
    // 清空客户相关信息
    form.customer_name = ''
    form.customer_department_id = ''
    form.department = ''
    form.contact_name = ''
    form.contact_phone = ''
    form.sales_person = ''
    form.sales_person_id = ''
    form.province = ''
    form.city = ''
    form.district = ''
    form.detail_address = ''
    customerDepartments.value = []
    cities.value = []
    districts.value = []
    return
  }

  // 加载客户部门列表
  await loadCustomerDepartments(customerId)

  const customer = customers.value.find(c => c.id == customerId || String(c.id) === String(customerId))
  console.log('选中的客户:', customer)
  console.log('customers数组:', customers.value)
  if (customer) {
    // 准备销售人员信息
    let sales_person_id = ''
    let sales_person = ''
    if (customer.departments && customer.departments.length > 0) {
      const dept = customer.departments[0]
      sales_person_id = dept.sales_person_id || customer.sales_person_id || ''
      sales_person = dept.sales_person || customer.sales_person || ''
    } else {
      sales_person_id = customer.sales_person_id || ''
      sales_person = customer.sales_person || ''
    }

    // 使用 Object.assign 确保响应式更新
    Object.assign(form, {
      customer_name: customer.customer_name,
      contact_name: customer.contact_person || '',
      contact_phone: customer.contact_phone || '',
      sales_person_id: sales_person_id,
      sales_person: sales_person
    })
    console.log('填充后的form:', form)

    // 同步地址
    if (customer.province) {
      form.province = customer.province
      form.city = customer.city || ''
      form.district = customer.district || ''
      form.detail_address = customer.detail_address || ''

      // 加载城市和区县选项
      const province = provinces.value.find(p => p.name === customer.province)
      if (province) {
        await fetchCities(province.code)
        if (customer.city) {
          const city = cities.value.find(c => c.name === customer.city)
          if (city) {
            await fetchDistricts(city.code)
          }
        }
      }
    }

    // 显示成功提示
    ElMessage.success(`已加载客户「${customer.customer_name}」信息`)
  }
}

// 加载客户部门列表
const loadCustomerDepartments = async (customerId) => {
  customerDepartments.value = []
  if (!customerId) return

  try {
    const response = await axios.get(`/api/customers/${customerId}/departments`)
    if (response.data?.success) {
      customerDepartments.value = response.data.data || []
    }
  } catch (error) {
    console.error('加载客户部门失败:', error)
    // 降级使用客户数据中的部门
    const customer = customers.value.find(c => String(c.id) === String(customerId))
    if (customer && customer.departments) {
      customerDepartments.value = customer.departments
    }
  }
}

// 部门选择变化
const handleDepartmentChange = (departmentId) => {
  if (!departmentId) {
    form.department = ''
    return
  }

  const dept = customerDepartments.value.find(d => d.id === departmentId)
  if (dept) {
    form.department = dept.name
    // 如果部门有地址，自动填充
    if (dept.province) {
      form.province = dept.province
      form.city = dept.city || ''
      form.district = dept.district || ''
      form.detail_address = dept.detail_address || ''
    }
    // 如果部门有联系人，自动填充
    if (dept.contact_person) {
      form.contact_name = dept.contact_person
    }
    if (dept.contact_phone) {
      form.contact_phone = dept.contact_phone
    }
    // 如果部门有销售，自动填充
    if (dept.sales_person_id) {
      form.sales_person_id = dept.sales_person_id
      form.sales_person = dept.sales_person || ''
    }
  }
}

// 省份变化
const handleProvinceChange = (value) => {
  form.city = ''
  form.district = ''
  form.province_code = ''
  form.city_code = ''
  form.district_code = ''
  cities.value = []
  districts.value = []
  if (value) {
    const province = provinces.value.find(p => p.name === value)
    if (province) {
      form.province_code = province.code
      // 直辖市特殊处理：如果该省份是直辖市，直接使用省级编码作为市级编码
      const directCityPrefixes = ['11', '12', '31', '50']
      const prefix = String(province.code).substring(0, 2)
      if (directCityPrefixes.includes(prefix)) {
        form.city_code = prefix + '0100'
      }
      fetchCities(province.code)
    }
  }
}

// 城市变化
const handleCityChange = (value) => {
  form.district = ''
  form.district_code = ''
  districts.value = []
  if (value) {
    const city = cities.value.find(c => c.name === value)
    if (city) {
      form.city_code = city.code
      fetchDistricts(city.code)
    }
  }
}

// 区县变化
const handleDistrictChange = (value) => {
  form.district_code = ''
  if (value) {
    const district = districts.value.find(d => d.name === value)
    if (district) {
      form.district_code = district.code
    }
  }
}

// 获取完整地址
const getFullAddress = (row) => {
  const parts = [row.province, row.city, row.district, row.detail_address].filter(Boolean)
  return parts.join('')
}

// 格式化金额数字 - 智能小数位显示
// 整数显示2位小数，小数显示实际位数（最多4位）
const formatNumber = (value) => {
  if (value === null || value === undefined || value === '') return '-'
  const num = Number(value)
  if (isNaN(num)) return '-'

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

// 搜索
const handleSearch = () => {
  pagination.page = 1
  fetchOrders()
}

// 重置搜索
const resetSearch = () => {
  searchForm.keyword = ''
  searchForm.order_no = ''
  searchForm.source_order_no = ''
  searchForm.customer_name = ''
  searchForm.sales_person = ''
  searchForm.vehicle_type_id = ''
  searchForm.regionFilter = []
  searchForm.contact_name = ''
  searchForm.contact_phone = ''
  searchForm.dateRange = []
  pagination.page = 1
  fetchOrders()
}

const formatDate = (date) => {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

const formatDisplayDate = (value) => {
  if (!value) return '-'
  const date = new Date(value)
  if (isNaN(date.getTime())) return value
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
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
  
  searchForm.dateRange = [formatDate(startDate), formatDate(endDate)]
  pagination.page = 1
  fetchOrders()
}

const isQuickDateActive = (type) => {
  if (searchForm.dateRange.length !== 2) return false
  
  const [start, end] = searchForm.dateRange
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

// 分页
const handleSizeChange = (size) => {
  pagination.pageSize = size
  fetchOrders()
}

const handlePageChange = (page) => {
  pagination.page = page
  fetchOrders()
}

// 用合并后的数据填充表单
const fillFormWithMergedData = async (data) => {
  // 重置表单
  resetForm()

  // 填充发货信息
  if (data.deliveryInfo) {
    form.delivery_date = data.deliveryInfo.delivery_date || ''
    form.delivery_order_no = data.deliveryInfo.delivery_order_no || ''
    form.source_order_no = data.deliveryInfo.source_order_no || ''
    form.sales_person = data.deliveryInfo.sales_person || ''
    form.customer_name = data.deliveryInfo.customer_name || ''
    form.contact_name = data.deliveryInfo.contact_person || ''
    form.contact_phone = data.deliveryInfo.contact_phone || ''
    form.detail_address = data.deliveryInfo.detail_address || ''

    // 查找并设置客户ID
    if (data.deliveryInfo.customer_name) {
      const customer = customers.value.find(c =>
        c.name === data.deliveryInfo.customer_name ||
        c.short_name === data.deliveryInfo.customer_name
      )
      if (customer) {
        form.customer_id = customer.id
        form.customer_name = customer.name
      }
    }
  }

  // 填充商品明细
  if (data.items && data.items.length > 0) {
    // 自动修复单位问题
    const { fixed, failed } = await autoFixUnits(data.items)
    if (fixed.length > 0) {
      ElMessage.success(`自动添加了 ${fixed.length} 个新单位`)
    }
    if (failed.length > 0) {
      console.warn('单位修复失败:', failed)
    }

    // 填充商品
    form.items = data.items.map(item => ({
      goods_name: item.goods_name || '',
      quantity: parseInt(item.quantity) || 0,
      pieces: parseInt(item.pieces) || 1,
      unit_weight: parseFloat(item.unit_weight) || 0,
      unit: item.unit || 'kg',
      batch_no: item.batch_no || '',
      location: item.location || '',
      is_free_freight: item.is_free_freight || false
    }))

    // 更新统计
    updateTotals()
  }

  // 确保车型数据已加载
  if (vehicleTypes.value.length === 0) {
    await fetchVehicleTypes()
  }

  // 设置默认车型
  if (vehicleTypes.value.length > 0 && !form.special_vehicle_type_id) {
    const defaultVehicle = vehicleTypes.value.find(v => v.name === '常温车')
    form.special_vehicle_type_id = defaultVehicle ? defaultVehicle.id : vehicleTypes.value[0].id
  }

  isEdit.value = false
  dialogTitle.value = '新增发货单（批量识别）'
  currentId.value = null
}

// 选择手动录入
const handleManualCreate = () => {
  showAddDialog()
}

// 选择图片识别
const handleImageRecognition = () => {
  // 检查是否存在未完成的草稿
  if (checkOcrDraft()) {
    // 有草稿，显示恢复对话框
    return
  }

  // 没有草稿，直接进入上传界面
  uploadDialogVisible.value = true
}

// 显示新增弹窗（保留原有功能）
const showAddDialog = async () => {
  isEdit.value = false
  dialogTitle.value = '新增发货单'
  currentId.value = null
  resetForm()
  // 确保车型数据已加载
  if (vehicleTypes.value.length === 0) {
    await fetchVehicleTypes()
  }
  // 设置默认车型为常温车，如果没有则选择第一个可用车型
  if (vehicleTypes.value.length > 0 && !form.special_vehicle_type_id) {
    const defaultVehicle = vehicleTypes.value.find(t => t.name === '常温车')
    form.special_vehicle_type_id = defaultVehicle ? defaultVehicle.id : vehicleTypes.value[0].id
  }
  dialogVisible.value = true
}

// 编辑 - 优先从后端 API 获取详情
const handleEdit = async (row) => {
  isEdit.value = true
  dialogTitle.value = '编辑发货单'
  currentId.value = row.id

  try {
    // 确保车型数据已加载
    if (vehicleTypes.value.length === 0) {
      await fetchVehicleTypes()
    }

    let data = null
    try {
      const res = await axios.get(`/api/delivery-orders/${row.id}`)
      if (res.data?.success) {
        data = res.data.data
      }
    } catch (apiError) {
      console.warn('后端详情获取失败，尝试本地存储:', apiError.message)
    }

    // 后端获取失败则回退到 localStorage
    if (!data) {
      const orders = getOrdersFromStorage()
      data = orders.find(order => order.id == row.id || String(order.id) === String(row.id))
    }

    if (data) {
      // 先加载客户列表以确保客户选择器能正确显示
      await searchCustomers('')

            // 将后端字段映射到前端表单字段，并把字符串数字提前转换为 Number
      const numericFields = ['total_quantity', 'total_weight', 'total_volume', 'freight_amount', 'packaging_fee', 'insurance_fee', 'upstairs_fee']
      const mappedData = {
        ...data,
        delivery_order_no: data.order_no || data.delivery_order_no,
        contact_name: data.contact_person || data.contact_name,
      }
      numericFields.forEach(field => {
        if (mappedData[field] !== undefined && mappedData[field] !== null && mappedData[field] !== '') {
          mappedData[field] = Number(mappedData[field])
        }
      })

      Object.assign(form, mappedData)

      // 若缺少区域编码，尝试根据名称补全（兼容本地存储数据）
      if (!form.province_code && form.province) {
        form.province_code = getRegionCodeByName(form.province)
      }
      if (!form.city_code && form.city) {
        // "市辖区"等无意义名称不转换，直辖市会在下面处理
        if (!['市辖区', '辖区', '县', '市'].includes(form.city)) {
          form.city_code = getRegionCodeByName(form.city)
        }
      }
      if (!form.district_code && form.district) {
        form.district_code = getRegionCodeByName(form.district)
      }

      // 直辖市特殊处理：如果城市编码为空，但省份编码是直辖市，使用市级编码
      if (!form.city_code && form.province_code) {
        const directCityPrefixes = ['11', '12', '31', '50']
        const prefix = String(form.province_code).substring(0, 2)
        if (directCityPrefixes.includes(prefix)) {
          form.city_code = prefix + '0100'
        }
      }

      // customer_id 保持原类型（后端 UUID 为字符串），用于选择器匹配
      if (form.customer_id) {
        // 加载客户部门列表
        await loadCustomerDepartments(form.customer_id)
      }

      // 确保 sales_person_id 是数字类型
      if (form.sales_person_id) {
        form.sales_person_id = Number(form.sales_person_id)
      }

      // 将后端 vehicle_type_id 映射到前端 special_vehicle_type_id（保持字符串，兼容 UUID）
      if (form.vehicle_type_id && !form.special_vehicle_type_id) {
        form.special_vehicle_type_id = String(form.vehicle_type_id)
      }

      // 验证车型ID是否存在，如果不存在则使用常温车或第一个可用车型
      if (form.special_vehicle_type_id) {
        const vehicleExists = vehicleTypes.value.some(t => String(t.id) === String(form.special_vehicle_type_id))
        if (!vehicleExists && vehicleTypes.value.length > 0) {
          const defaultVehicle = vehicleTypes.value.find(t => t.name === '常温车')
          form.special_vehicle_type_id = defaultVehicle ? String(defaultVehicle.id) : String(vehicleTypes.value[0].id)
        }
      } else if (vehicleTypes.value.length > 0) {
        // 如果没有车型数据，默认设置为常温车或第一个可用车型
        const defaultVehicle = vehicleTypes.value.find(t => t.name === '常温车')
        form.special_vehicle_type_id = defaultVehicle ? String(defaultVehicle.id) : String(vehicleTypes.value[0].id)
      }

      // 加载省市区选项
      if (form.province) {
        const province = provinces.value.find(p => p.name === form.province)
        if (province) {
          await fetchCities(province.code)
          if (form.city) {
            const city = cities.value.find(c => c.name === form.city)
            if (city) {
              await fetchDistricts(city.code)
            }
          }
        }
      }

      // 同步商品明细字段（后端 items -> 前端 items）
      if (data.items && Array.isArray(data.items)) {
        form.items = data.items.map(item => ({
          goods_name: item.goods_name || '',
          quantity: Number(item.quantity) || 0,
          pieces: Number(item.pieces) || Number(item.quantity) || 1,
          unit: item.main_unit || item.unit || 'kg',
          unit_weight: Number(item.unit_weight) || 0,
          weight: Number(item.weight) || Number(item.unit_weight) || 0,
          volume: Number(item.volume) || Number(item.unit_volume) || 0,
          batch_no: item.batch_no || '',
          location: item.location || '',
          item_remark: item.item_remark || '',
          is_free_freight: item.is_free_freight || false,
          is_heat_preservation: item.is_heat_preservation || false,
          is_chartered: item.is_chartered || false,
          is_dangerous: item.is_dangerous || false,
        }))
      }

      // 加载其他费用
      otherFees.value = data.other_fees_detail || []

      // 重新计算总重量、运费和阶梯费用（确保编辑时重量和费用都正确）
      nextTick(async () => {
        await recalculateTotals()
      })
    } else {
      ElMessage.error('发货单不存在')
      return
    }
  } catch (error) {
    console.error('获取发货单详情失败:', error)
    ElMessage.error('获取发货单详情失败')
    return
  }

  dialogVisible.value = true
}

// 删除
const handleDelete = (row) => {
  ElMessageBox.confirm(
    `确定要删除发货单 "${row.order_no}" 吗？`,
    '确认删除',
    {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    }
  ).then(async () => {
    try {
      const res = await axios.delete(`/api/delivery-orders/${row.id}`)
      if (res.data.success) {
        ElMessage.success('删除成功')
        fetchOrders(true)
      }
    } catch (error) {
      ElMessage.error('删除失败')
    }
  }).catch(() => {})
}

// 添加商品
const addItem = () => {
  form.items.push({
    goods_name: '',
    quantity: 1,
    pieces: 1,
    unit_weight: 0,
    unit: 'kg',
    batch_no: '',
    location: '',
    item_remark: '',
    is_free_freight: false
  })
}

// 删除商品
const removeItem = (index) => {
  form.items.splice(index, 1)
  // 重新计算总重量和阶梯费用
  recalculateTotals()
}

// 处理单位变化
const handleUnitChange = (index, newUnit) => {
  const item = form.items[index]
  if (!item) return

  // 检查单位是否存在，不存在则自动添加
  const unitInfo = getUnitInfo(newUnit)
  if (!unitInfo) {
    // 自动添加到数量单位分类
    console.log(`新单位 "${newUnit}" 将被自动添加到单位库`)
  }

  item.unit = newUnit
}

// 处理商品选择变化
const handleItemSelectionChange = (selection) => {
  selectedItems.value = selection
}

// 全选/取消全选
const handleSelectAllItems = (val) => {
  // 这里需要通过表格的toggleAllSelection方法来实现
  // 由于Element Plus的表格选择是组件内部状态，这里仅更新状态
  selectAllItems.value = val
}

// 批量设置单位
const batchSetUnit = () => {
  if (!batchUnit.value || selectedItems.value.length === 0) {
    ElMessage.warning('请选择要设置单位的商品')
    return
  }

  // 获取选中项的索引
  const selectedIndices = []
  form.items.forEach((item, index) => {
    if (selectedItems.value.includes(item)) {
      selectedIndices.push(index)
    }
  })

  // 批量设置单位
  selectedIndices.forEach(index => {
    form.items[index].unit = batchUnit.value
  })

  ElMessage.success(`已为 ${selectedIndices.length} 个商品设置单位"${batchUnit.value}"`)
}

// 从localStorage获取运费规则（只使用V4版本）
const getFreightRulesFromStorage = () => {
  const stored = localStorage.getItem('freightRules_v4')
  if (stored) {
    return JSON.parse(stored)
  }
  return []
}

// 根据地址和车型计算运费（增强版，支持计算详情展示）
const calculateFreight = () => {
  // 获取地址信息 - 优先使用编码，如果没有编码则使用名称
  // 使用 getRegionCodesByName 获取所有可能的编码（处理重复名称如"铁西区"）
  const provinceCodes = form.province_code ? [form.province_code] : getRegionCodesByName(form.province)
  const cityCodes = form.city_code ? [form.city_code] : getRegionCodesByName(form.city)
  const districtCodes = form.district_code ? [form.district_code] : getRegionCodesByName(form.district)
  
  // 合并所有可能的编码
  let allCodes = [...provinceCodes, ...cityCodes, ...districtCodes].filter(Boolean)
  
  // 如果没有有效的区域编码，尝试从详细地址解析
  if (allCodes.length === 0 && form.detail_address) {
    console.log('[calculateFreight] 没有找到区域编码，尝试从详细地址解析:', form.detail_address)
    const parsedCodes = getRegionCodesFromAddress(form.detail_address)
    console.log('[calculateFreight] 从地址解析的编码:', parsedCodes)
    
    if (parsedCodes.length > 0) {
      allCodes = parsedCodes
      
      // 同时更新表单中的省市区信息
      const parsedAddress = parseAddress(form.detail_address)
      if (parsedAddress.province && !form.province) {
        form.province = parsedAddress.province.name
        form.province_code = parsedAddress.province.code
      }
      if (parsedAddress.city && !form.city) {
        form.city = parsedAddress.city.name
        form.city_code = parsedAddress.city.code
      }
      if (parsedAddress.district && !form.district) {
        form.district = parsedAddress.district.name
        form.district_code = parsedAddress.district.code
      }
    }
  }
  
  const vehicleTypeId = form.special_vehicle_type_id
  const totalWeight = Number(form.total_weight) || 0

  console.log('[calculateFreight] 原始地址信息:', { 
    province: form.province, 
    city: form.city, 
    district: form.district,
    province_code: form.province_code,
    city_code: form.city_code,
    district_code: form.district_code
  })
  console.log('[calculateFreight] 转换后的所有可能编码:', { provinceCodes, cityCodes, districtCodes, allCodes, vehicleTypeId, totalWeight })

  // 重置计算详情
  freightCalculationDetail.matchedRule = null
  freightCalculationDetail.matchedTier = null
  freightCalculationDetail.calculationSteps = []
  freightCalculationDetail.isCalculating = true

  // 添加初始步骤
  freightCalculationDetail.calculationSteps.push({
    title: '准备计算',
    formula: `商品总重量 = ${totalWeight.toFixed(2)} kg`,
    result: `${totalWeight.toFixed(2)} kg`,
    isHighlight: false
  })

  // 优先使用V4版本计算运费 - 使用所有可能的编码
  const regionCodes = allCodes
  
  // 尝试从V4规则获取详情
  const v4Result = calculateFreightWithDetail(totalWeight, vehicleTypeId, regionCodes)
  console.log('[calculateFreight] V4结果:', v4Result)
  
  if (v4Result.amount > 0) {
    console.log('[calculateFreight] 使用V4规则计算结果:', v4Result.amount)
    
    // 更新计算详情
    freightCalculationDetail.matchedRule = v4Result.rule
    freightCalculationDetail.matchedTier = v4Result.tier
    freightCalculationDetail.configName = v4Result.configName
    freightCalculationDetail.pricingType = v4Result.pricingType
    freightCalculationDetail.calculationSteps = v4Result.steps
    freightCalculationDetail.isCalculating = false
    
    return Math.round(v4Result.amount * 100) / 100
  }

  console.log('[calculateFreight] V4规则未匹配，尝试使用旧版本规则')
  
  freightCalculationDetail.calculationSteps.push({
    title: '尝试V4规则',
    formula: '检查V4运费规则...',
    result: '未找到匹配规则',
    isHighlight: false
  })

  // 回退到旧版本规则
  const freightRules = getFreightRulesFromStorage()
  if (!freightRules || freightRules.length === 0) {
    console.log('[calculateFreight] 没有运费规则')
    freightCalculationDetail.calculationSteps.push({
      title: '检查规则',
      formula: '检查本地运费规则...',
      result: '未找到任何运费规则',
      isHighlight: true
    })
    freightCalculationDetail.isCalculating = false
    return 0
  }

  // 查找匹配的运费规则
  // 1. 先按车型匹配
  let matchedRules = freightRules.filter(rule => {
    // 检查规则是否启用
    if (rule.is_active === false) return false
    // 车型匹配（支持字符串和数字比较）
    const ruleVehicleId = rule.vehicle_type_id?.toString()
    const formVehicleId = vehicleTypeId?.toString()
    const match = ruleVehicleId === formVehicleId
    console.log(`[calculateFreight] 车型匹配检查: 规则车型=${ruleVehicleId}, 表单车型=${formVehicleId}, 匹配=${match}`)
    return match
  })

  console.log('[calculateFreight] 车型匹配的规则数:', matchedRules.length)

  if (matchedRules.length === 0) {
    freightCalculationDetail.calculationSteps.push({
      title: '车型匹配',
      formula: `查找车型ID = ${vehicleTypeId} 的规则`,
      result: '未找到匹配车型的规则',
      isHighlight: true
    })
  }

  // 2. 再按区域匹配
  matchedRules = matchedRules.filter(rule => {
    // 检查区域是否匹配（支持省、市、区多级匹配）
    const ruleRegions = rule.region_codes || []
    
    // 获取所有可能的区域代码（包括省、市、区）
    const possibleCodes = []
    
    // 从regionData查找区域代码（element-china-area-data使用value和label）
    const provinceData = regionData.find(p => p.label === province)
    if (provinceData) {
      possibleCodes.push(provinceData.value) // 省份代码
      
      // 查找城市
      const cityData = provinceData.children?.find(c => c.label === city)
      if (cityData) {
        possibleCodes.push(cityData.value) // 城市代码
        
        // 查找区县
        const districtData = cityData.children?.find(d => d.label === district)
        if (districtData) {
          possibleCodes.push(districtData.value) // 区县代码
        }
      }
    }
    
    // 同时支持名称匹配（有些规则可能存储的是名称）
    const possibleNames = [province, city, district].filter(Boolean)
    
    console.log('[calculateFreight] 地址:', { province, city, district })
    console.log('[calculateFreight] 可能的区域代码:', possibleCodes)
    console.log('[calculateFreight] 可能的区域名称:', possibleNames)
    console.log('[calculateFreight] 规则区域代码:', ruleRegions)
    
    // 检查是否有匹配的区域（支持代码匹配或名称匹配）
    return ruleRegions.some(code => {
      // 代码匹配
      if (possibleCodes.includes(code)) return true
      // 名称匹配（有些规则可能存储的是名称）
      if (possibleNames.includes(code)) return true
      return false
    })
  })

  console.log('[calculateFreight] 区域匹配的规则数:', matchedRules.length)

  if (matchedRules.length === 0) {
    console.log('[calculateFreight] 未找到匹配的运费规则')
    freightCalculationDetail.calculationSteps.push({
      title: '区域匹配',
      formula: `查找区域: ${province} ${city} ${district}`,
      result: '未找到匹配区域的规则',
      isHighlight: true
    })
    freightCalculationDetail.isCalculating = false
    return 0
  }

  // 使用第一个匹配的规则计算运费
  const rule = matchedRules[0]
  
  // 更新匹配的规则信息
  freightCalculationDetail.matchedRule = rule

  console.log('[calculateFreight] 使用规则:', rule.rule_name, '计费类型:', rule.pricing_type)
  
  freightCalculationDetail.calculationSteps.push({
    title: '匹配规则',
    formula: `规则名称: ${rule.rule_name}`,
    result: `计费类型: ${getPricingTypeLabel(rule.pricing_type)}`,
    isHighlight: false
  })

  let freightAmount = 0

  if (rule.pricing_type === 'tiered_price' && rule.tier_rules && rule.tier_rules.length > 0) {
    // 阶梯计费
    // 判断价格单位：如果阶梯阈值大于10000，认为是按kg计费；否则需要转换
    // 注意：FreightRules.vue中已将吨转换为kg（乘以1000），但价格可能还是元/吨
    const firstTier = rule.tier_rules[0]
    const isPricePerTon = firstTier.min >= 1000 || (firstTier.max && firstTier.max >= 1000)
    // 价格转换系数：如果阈值已经是kg级别（>1000），但价格可能是元/吨，需要除以1000
    const priceFactor = isPricePerTon ? 0.001 : 1
    
    console.log('[calculateFreight] 阶梯计费单位判断:', { isPricePerTon, priceFactor, firstTierMin: firstTier.min })
    
    freightCalculationDetail.calculationSteps.push({
      title: '阶梯匹配',
      formula: `查找重量 ${totalWeight.toFixed(2)}kg 对应的阶梯`,
      result: `共 ${rule.tier_rules.length} 个阶梯`,
      isHighlight: false
    })
    
    // 找到匹配的阶梯
    const matchedTier = rule.tier_rules.find(tier => {
      const min = tier.min || 0
      const max = tier.max
      if (max === null || max === undefined) {
        return totalWeight >= min
      }
      return totalWeight >= min && totalWeight < max
    })

    if (matchedTier) {
      // 应用价格转换系数
      const pricePerKg = matchedTier.price * priceFactor
      freightAmount = pricePerKg * totalWeight
      
      // 更新匹配的阶梯
      freightCalculationDetail.matchedTier = matchedTier
      
      freightCalculationDetail.calculationSteps.push({
        title: '匹配阶梯',
        formula: `${matchedTier.min} - ${matchedTier.max || '∞'} kg, 单价: ¥${matchedTier.price}/${isPricePerTon ? '吨' : 'kg'}`,
        result: `转换系数: ${priceFactor}, 实际单价: ¥${pricePerKg.toFixed(4)}/kg`,
        isHighlight: false
      })
      
      freightCalculationDetail.calculationSteps.push({
        title: '计算运费',
        formula: `${totalWeight.toFixed(2)} kg × ¥${pricePerKg.toFixed(4)}/kg`,
        result: `¥${freightAmount.toFixed(2)}`,
        isHighlight: true
      })
      
      console.log('[calculateFreight] 阶梯计费:', { weight: totalWeight, tier: matchedTier, pricePerKg, amount: freightAmount })
    } else {
      // 使用最后一个阶梯的价格
      const lastTier = rule.tier_rules[rule.tier_rules.length - 1]
      const pricePerKg = lastTier.price * priceFactor
      freightAmount = pricePerKg * totalWeight
      
      freightCalculationDetail.matchedTier = lastTier
      
      freightCalculationDetail.calculationSteps.push({
        title: '使用最后阶梯',
        formula: `未匹配到阶梯，使用最后阶梯: ${lastTier.min} - ${lastTier.max || '∞'} kg`,
        result: `¥${freightAmount.toFixed(2)}`,
        isHighlight: true
      })
      
      console.log('[calculateFreight] 使用最后阶梯:', { weight: totalWeight, tier: lastTier, pricePerKg, amount: freightAmount })
    }

    // 检查最低收费
    if (rule.minimum_charge > 0 && freightAmount < rule.minimum_charge) {
      const originalAmount = freightAmount
      freightAmount = rule.minimum_charge
      
      freightCalculationDetail.calculationSteps.push({
        title: '最低收费限制',
        formula: `计算运费 ¥${originalAmount.toFixed(2)} < 最低收费 ¥${rule.minimum_charge.toFixed(2)}`,
        result: `最终运费: ¥${freightAmount.toFixed(2)}`,
        isHighlight: true
      })
      
      console.log('[calculateFreight] 应用最低收费:', rule.minimum_charge)
    }
  } else if (rule.pricing_type === 'fixed_price') {
    // 按单计费
    freightAmount = rule.price || 0
    
    freightCalculationDetail.calculationSteps.push({
      title: '固定计费',
      formula: `按单计费: ¥${rule.price?.toFixed(2) || '0.00'}/单`,
      result: `¥${freightAmount.toFixed(2)}`,
      isHighlight: true
    })
    
    console.log('[calculateFreight] 按单计费:', freightAmount)
  } else {
    // 按重量计费
    freightAmount = (rule.price || 0) * totalWeight
    
    freightCalculationDetail.calculationSteps.push({
      title: '按重量计费',
      formula: `${totalWeight.toFixed(2)} kg × ¥${(rule.price || 0).toFixed(2)}/kg`,
      result: `¥${freightAmount.toFixed(2)}`,
      isHighlight: true
    })
    
    console.log('[calculateFreight] 按重量计费:', { weight: totalWeight, price: rule.price, amount: freightAmount })
  }

  freightCalculationDetail.isCalculating = false
  return Math.round(freightAmount * 100) / 100
}

// 从后端实时计算运费（优先使用，失败时回退到本地规则）
let freightCalculationAbortController = null
const calculateFreightAsync = async () => {
  let province = form.province_code || form.province || ''
  let city = form.city_code || form.city || ''
  let district = form.district_code || form.district || ''
  const vehicleTypeId = form.special_vehicle_type_id || null

  // 标准化省份编码：2位或4位补全为6位
  if (province && /^\d{2}$/.test(province)) {
    province = province + '0000'
  }
  if (province && /^\d{4}$/.test(province)) {
    province = province + '00'
  }

  // 标准化城市编码：4位补全为6位
  if (city && /^\d{4}$/.test(city)) {
    city = city + '00'
  }

  // 中文名称转编码
  if (province && !/^\d{6}$/.test(province)) {
    province = getRegionCodeByName(province) || province
  }
  if (city && !/^\d{6}$/.test(city)) {
    city = getRegionCodeByName(city) || city
  }
  if (district && !/^\d{6}$/.test(district)) {
    district = getRegionCodeByName(district) || district
  }

  // 直辖市特殊处理：城市为空时使用市级编码
  if (!city && /^\d{6}$/.test(province)) {
    const directCityPrefixes = ['11', '12', '31', '50']
    const prefix = province.substring(0, 2)
    if (directCityPrefixes.includes(prefix)) {
      city = prefix + '0100'
    }
  }

  // 验证车型ID是否有效，无效则回退到默认车型（常温车或第一个可用车型）
  let finalVehicleTypeId = vehicleTypeId
  const validVehicle = vehicleTypes.value.find(v => String(v.id) === String(vehicleTypeId))
  if (!validVehicle) {
    console.warn('[calculateFreightAsync] 车型ID无效:', vehicleTypeId)
    if (vehicleTypes.value.length > 0) {
      // 优先使用常温车
      const defaultVehicle = vehicleTypes.value.find(v => v.name === '常温车')
      finalVehicleTypeId = defaultVehicle ? defaultVehicle.id : vehicleTypes.value[0].id
    } else {
      // 车型列表未加载时的兜底：使用后端常温车ID
      finalVehicleTypeId = 'e6353e70-bc6b-4eef-92f7-fe0510c0eb58'
    }
    console.warn('[calculateFreightAsync] 回退到默认车型:', {
      originalVehicleTypeId: vehicleTypeId,
      defaultVehicleTypeId: finalVehicleTypeId
    })
  }

  console.log('[calculateFreightAsync] 运费计算参数:', {
    province_code: form.province_code,
    province_name: form.province,
    city_code: form.city_code,
    city_name: form.city,
    district_code: form.district_code,
    district_name: form.district,
    detail_address: form.detail_address,
    original_vehicle_type_id: vehicleTypeId,
    final_vehicle_type_id: finalVehicleTypeId,
    normalized: { province, city, district }
  })

  if (!province || !city || !finalVehicleTypeId || form.items.length === 0) {
    console.warn('[calculateFreightAsync] 参数不完整，跳过计算:', { province, city, vehicleTypeId: finalVehicleTypeId, itemsCount: form.items.length })
    freightCalculationDetail.isCalculating = false
    return 0
  }

  freightCalculationDetail.isCalculating = true

  // 取消上一次未完成的请求
  if (freightCalculationAbortController) {
    freightCalculationAbortController.abort()
  }
  freightCalculationAbortController = new AbortController()

  const freightRules = getFreightRulesFromStorage()

  const payload = {
    province,
    city,
    district,
    vehicle_type_id: String(finalVehicleTypeId),
    freight_rules: freightRules,
    items: form.items.map(item => {
      const unitWeight = Number(item.unit_weight) || 0
      const pieces = Number(item.pieces) || 0
      const itemQuantity = Number(item.quantity) || 0
      // quantity 字段本身就是总重量(kg)，直接使用
      const calcWeight = itemQuantity || (unitWeight * pieces) || 0
      const totalWeight = Number(item.total_weight) || calcWeight
      return {
        goods_name: item.goods_name || '',
        quantity: itemQuantity,
        pieces: pieces,
        unit_weight: unitWeight,
        total_weight: totalWeight,
        is_free_freight: item.is_free_freight || false,
      }
    }),
    other_fees: (form.other_fees || []).map(fee => ({
      rule_id: fee.rule_id,
      quantity: Number(fee.quantity) || 1,
    })),
  }

  try {
    const res = await axios.post('/api/delivery-orders/calculate-freight', payload, {
      signal: freightCalculationAbortController.signal,
    })

    if (res.data?.success && res.data?.data) {
      const data = res.data.data
      const amount = Number(data.freight_amount) || 0

      freightCalculationDetail.matchedRule = data.freight_rule_id
        ? {
            id: data.freight_rule_id,
            name: data.vehicle_type_name || '已匹配规则',
            pricing_type: data.pricing_type,
            unit_price: data.unit_price,
            fixed_price: data.fixed_price,
          }
        : null
      freightCalculationDetail.pricingType = data.pricing_type || ''
      freightCalculationDetail.configName = data.vehicle_type_name || ''
      freightCalculationDetail.calculationSteps = [
        {
          title: '准备计算',
          formula: `商品总重量 = ${(data.total_weight || 0).toFixed(2)} kg`,
          result: `${(data.total_weight || 0).toFixed(2)} kg`,
          isHighlight: false,
        },
        {
          title: '计费重量',
          formula: `总重 ${(data.total_weight || 0).toFixed(2)} kg - 免运费重量 ${(data.free_freight_weight || 0).toFixed(2)} kg`,
          result: `${(data.charge_weight || 0).toFixed(2)} kg`,
          isHighlight: false,
        },
        {
          title: '计算运费',
          formula: data.pricing_type === 'fixed_price'
            ? `固定价: ¥${(data.fixed_price || 0).toFixed(2)}/单`
            : `计费重量 × 单价 = ${(data.charge_weight || 0).toFixed(2)} kg × ¥${(data.unit_price || 0).toFixed(2)}/kg`,
          result: `¥${amount.toFixed(2)}`,
          isHighlight: true,
        },
      ]

      if ((data.other_fees_total || 0) > 0) {
        freightCalculationDetail.calculationSteps.push({
          title: '其他费用',
          formula: `其他费用合计`,
          result: `¥${Number(data.other_fees_total).toFixed(2)}`,
          isHighlight: false,
        })
      }

      freightCalculationDetail.isCalculating = false
      return amount
    }
  } catch (error) {
    if (error.name === 'AbortError' || error.code === 'ERR_CANCELED') {
      return 0
    }
    console.warn('后端运费计算失败，回退到本地规则:', error.message)
  }

  // 回退到本地规则
  return calculateFreight()
}

// 构建区域名称到代码的映射
const buildNameToCodeMap = () => {
  const map = {}
  regionData.forEach(province => {
    map[province.label] = province.value
    province.children?.forEach(city => {
      map[city.label] = city.value
      city.children?.forEach(district => {
        // 如果有重复的名称，保存为数组
        if (map[district.label]) {
          if (!Array.isArray(map[district.label])) {
            map[district.label] = [map[district.label]]
          }
          map[district.label].push(district.value)
        } else {
          map[district.label] = district.value
        }
      })
    })
  })
  return map
}

const nameToCodeMap = buildNameToCodeMap()
console.log('[nameToCodeMap] 铁西区:', nameToCodeMap['铁西区'])

// 计算运费并返回详细信息（用于V4规则）- 使用新的编码工具模块
const calculateFreightWithDetail = (weight, vehicleTypeId, regionCodes) => {
  const result = {
    amount: 0,
    rule: null,
    config: null,
    tier: null,
    steps: [],
    configName: null,
    pricingType: null
  }

  // 从localStorage获取V4规则
  const v4RulesStr = localStorage.getItem('freightRules_v4')
  if (!v4RulesStr) {
    return result
  }

  const v4Rules = JSON.parse(v4RulesStr)
  if (!v4Rules || v4Rules.length === 0) {
    return result
  }

  // 使用新的工具模块处理编码
  const codeArray = Array.isArray(regionCodes) ? regionCodes : [regionCodes]
  
  // 标准化编码：将名称转换为编码，并过滤无效编码
  const validCodes = codeArray
    .map(code => isValidRegionCode(code) ? code : null)
    .filter(Boolean)
  const nameCodes = convertNamesToCodes(codeArray)
  const allPossibleCodes = [...new Set([...validCodes, ...nameCodes])]
  
  if (allPossibleCodes.length === 0) {
    console.log('[calculateFreightWithDetail] 没有有效的区域编码')
    return result
  }

  console.log('[calculateFreightWithDetail] 标准化后的编码:', allPossibleCodes)

  // 查找匹配的规则 - 使用新的编码匹配逻辑
  const matchedRule = v4Rules.find(rule => {
    if (!rule.is_active) return false
    if (rule.vehicle_type_id?.toString() !== vehicleTypeId?.toString()) return false
    
    // 使用新的编码匹配函数
    return rule.region_configs?.some(config => {
      const configCodes = config.region_codes || []
      return isRegionCodeMatchAny(configCodes, allPossibleCodes)
    })
  })

  if (!matchedRule) {
    console.log('[calculateFreightWithDetail] 未找到匹配的规则')
    return result
  }

  console.log('[calculateFreightWithDetail] 找到匹配规则:', matchedRule.id)
  result.rule = matchedRule

  // 找到匹配的区域配置
  const matchedConfig = matchedRule.region_configs?.find(config => {
    const configCodes = config.region_codes || []
    return isRegionCodeMatchAny(configCodes, allPossibleCodes)
  })

  if (!matchedConfig) {
    console.log('[calculateFreightWithDetail] 未找到匹配的配置')
    return result
  }

  console.log('[calculateFreightWithDetail] 匹配到的配置:', matchedConfig.name)
  result.config = matchedConfig
  result.configName = matchedConfig.name
  result.pricingType = matchedConfig.pricing_type

  // 添加计算步骤
  result.steps.push({
    title: '匹配规则',
    formula: `规则: ${matchedConfig.name || matchedRule.id}`,
    result: `车型: ${getVehicleTypeName(matchedRule.vehicle_type_id)}`,
    isHighlight: false
  })

  // 根据计费类型计算运费
  if (matchedConfig.pricing_type === 'fixed_price') {
    result.amount = matchedConfig.price || 0
    result.steps.push({
      title: '固定价格计费',
      formula: `固定费用: ¥${matchedConfig.price?.toFixed(2) || '0.00'}`,
      result: `¥${result.amount.toFixed(2)}`,
      isHighlight: true
    })
  } else if ((matchedConfig.pricing_type === 'tiered_price' || matchedConfig.pricing_type === 'tiered') && matchedConfig.tiered_rules) {
    // 阶梯计费
    const matchedTier = matchedConfig.tiered_rules.find(tier => {
      const min = tier.min || 0
      const max = tier.max
      if (max === null || max === undefined || max === 0) {
        return weight >= min
      }
      return weight >= min && weight < max
    })

    if (matchedTier) {
      result.tier = matchedTier
      result.amount = matchedTier.price * weight
      
      result.steps.push({
        title: '阶梯匹配',
        formula: `${matchedTier.min} - ${matchedTier.max || '∞'} kg, 单价: ¥${matchedTier.price.toFixed(2)}/kg`,
        result: '匹配成功',
        isHighlight: false
      })
      
      result.steps.push({
        title: '计算运费',
        formula: `${weight.toFixed(2)} kg × ¥${matchedTier.price.toFixed(2)}/kg`,
        result: `¥${result.amount.toFixed(2)}`,
        isHighlight: true
      })
    }
  } else {
    // 按重量计费
    result.amount = (matchedConfig.price || 0) * weight
    result.steps.push({
      title: '按重量计费',
      formula: `${weight.toFixed(2)} kg × ¥${(matchedConfig.price || 0).toFixed(2)}/kg`,
      result: `¥${result.amount.toFixed(2)}`,
      isHighlight: true
    })
  }

  return result
}

// 计算总重量和总数量
// 注意：quantity 字段本身就是商品的总重量（kg），由用户/OCR直接录入
// unit_weight（单重）仅作为信息展示，不参与重量计算
// pieces（件数）是包装件数，独立记录
const recalculateTotals = async () => {
  let totalWeight = 0
  let totalQuantity = 0
  let totalPieces = 0

  form.items.forEach((item, index) => {
    const itemUnitWeight = parseFloat(item.unit_weight) || 0
    const itemPieces = parseInt(item.pieces) || 0
    // quantity = 商品的总重量（kg），直接使用用户录入的值，不要修改
    const itemQuantity = parseFloat(item.quantity) || 0
    // 每个商品的 total_weight = quantity（数量字段本身就是重量）
    item.total_weight = itemQuantity

    console.log(`[recalculateTotals] 商品[${index}]:`, { 
      goods_name: item.goods_name,
      unit_weight: itemUnitWeight,
      pieces: itemPieces,
      quantity: itemQuantity,
      total_weight: itemQuantity
    })
    totalWeight += itemQuantity
    totalQuantity += itemQuantity
    totalPieces += itemPieces
  })

  form.total_weight = totalWeight
  form.total_quantity = totalQuantity

  console.log('[recalculateTotals] 计算结果:', { totalWeight, totalQuantity, totalPieces, itemsCount: form.items.length })

  // 计算运费
  form.freight_amount = await calculateFreightAsync()

  // 重新计算阶梯费用
  recalculateTieredFees()
}

// 重新计算阶梯费用（V2版本）
const recalculateTieredFees = () => {
  console.log('[recalculateTieredFees] 开始计算，总重量:', form.total_weight)
  form.other_fees.forEach((fee, index) => {
    if (!fee.fee_rule_key) return
    
    const option = feeRuleOptions.value.find(opt => opt.key === fee.fee_rule_key)
    if (!option) return
    
    console.log(`[recalculateTieredFees] 费用项 ${index}:`, {
      fee_rule_key: fee.fee_rule_key,
      fee_type_name: option.fee_type_name,
      pricing_type: option.region_config.pricing_type
    })
    
    if (option.region_config.pricing_type === 'tiered') {
      // 根据实际重量计算阶梯费用
      const weight = form.total_weight || 0
      if (option.region_config.tiered_rules && weight > 0) {
        const tieredPrice = calculateTieredFee(weight, option.region_config.tiered_rules)
        fee.amount = tieredPrice
        console.log(`[recalculateTieredFees] 阶梯计费结果:`, { weight, tieredPrice })
      }
    }
  })
}

// 计算费用金额（V2版本）
const calculateFeeAmount = (index) => {
  const fee = form.other_fees[index]
  if (!fee) return

  // 检查是否是阶梯计费
  if (fee.pricing_type === 'tiered') {
    const option = feeRuleOptions.value.find(opt => opt.key === fee.fee_rule_key)
    if (option && option.region_config.tiered_rules) {
      // 根据实际重量计算阶梯费用
      const weight = form.total_weight || 0
      const tieredPrice = calculateTieredFee(weight, option.region_config.tiered_rules)
      fee.amount = tieredPrice
      return
    }
  }
  
  // 普通计费：简单乘法
  fee.amount = (fee.unit_price || 0) * (fee.quantity || 0)
}

// 添加其他费用
const addOtherFee = () => {
  form.other_fees.push({
    fee_rule_key: '',
    fee_type_id: '',
    region_config_index: null,
    pricing_type: '',
    unit_price: 0,
    unit: '',
    quantity: 1,
    amount: 0,
    remark: ''
  })
}

// 删除其他费用
const removeOtherFee = (index) => {
  form.other_fees.splice(index, 1)
}

// 费用规则选择变化时更新单价（V2版本）
const handleFeeRuleChangeV2 = (index) => {
  const fee = form.other_fees[index]
  const feeRuleKey = fee.fee_rule_key
  
  if (!feeRuleKey) {
    fee.fee_type_id = ''
    fee.region_config_index = null
    fee.pricing_type = ''
    fee.unit_price = 0
    fee.unit = ''
    fee.amount = 0
    return
  }
  
  const option = feeRuleOptions.value.find(opt => opt.key === feeRuleKey)
  if (option) {
    fee.fee_type_id = option.fee_type_id
    fee.region_config_index = option.region_config_index
    fee.pricing_type = option.region_config.pricing_type
    fee.unit_price = option.region_config.unit_price || 0
    fee.unit = option.region_config.unit || ''
    fee.quantity = 1
    
    // 计算金额
    if (fee.pricing_type === 'tiered') {
      // 阶梯计费
      const weight = form.actual_weight || 0
      if (option.region_config.tiered_rules && weight > 0) {
        const tieredPrice = calculateTieredFee(weight, option.region_config.tiered_rules)
        fee.amount = tieredPrice
      } else {
        fee.amount = fee.unit_price * fee.quantity
      }
    } else {
      fee.amount = fee.unit_price * fee.quantity
    }
  }
}

// 提交表单 - 调用后端 API
const handleSubmit = async () => {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  if (form.items.length === 0) {
    ElMessage.warning('请至少添加一个商品')
    return
  }

  submitLoading.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 300))

    // 保存前确保区域编码已填充，避免后端只拿到名称时无法转码（数据库区域表可能缺失）
    if (!form.province_code && form.province) {
      form.province_code = getRegionCodeByName(form.province)
    }
    if (!form.city_code && form.city) {
      if (!['市辖区', '辖区', '县', '市'].includes(form.city)) {
        form.city_code = getRegionCodeByName(form.city)
      }
    }
    if (!form.district_code && form.district) {
      form.district_code = getRegionCodeByName(form.district)
    }
    // 直辖市兜底：城市编码为空时，使用省级前缀生成市级编码
    if (!form.city_code && form.province_code) {
      const directCityPrefixes = ['11', '12', '31', '50']
      const prefix = String(form.province_code).substring(0, 2)
      if (directCityPrefixes.includes(prefix)) {
        form.city_code = prefix + '0100'
      }
    }

    // 携带前端 V4 运费规则，保证后端保存时使用和预览完全一致的规则
    const freightRules = getFreightRulesFromStorage()

    // 构造后端需要的 payload
    const payload = {
      customer_id: form.customer_id ? String(form.customer_id) : null,
      customer_name: form.customer_name || null,
      customer_department_id: form.customer_department_id || null,
      department: form.department || null,
      delivery_date: form.delivery_date || null,
      source_order_no: form.source_order_no || null,
      sales_person: form.sales_person || null,
      province: form.province || null,
      province_code: form.province_code || null,
      city: form.city || null,
      city_code: form.city_code || null,
      district: form.district || null,
      district_code: form.district_code || null,
      detail_address: form.detail_address || null,
      contact_person: form.contact_name || null,
      contact_phone: form.contact_phone || null,
      vehicle_type_id: form.special_vehicle_type_id ? String(form.special_vehicle_type_id) : null,
      remark: form.remark || null,
      items: form.items.map(item => {
        const unitWeight = Number(item.unit_weight) || 0
        const pieces = Number(item.pieces) || 0
        // quantity 字段本身就是商品总重量（kg），直接使用用户录入的值
        const quantity = Number(item.quantity) || 0
        // total_weight = quantity（数量即重量）
        const totalWeight = (Number(item.total_weight) > 0) ? Number(item.total_weight) : quantity
        return {
          goods_name: item.goods_name,
          quantity: quantity,
          pieces: pieces,
          unit_weight: unitWeight,
          total_weight: totalWeight,
          volume: Number(item.volume) || 0,
          unit_volume: Number(item.unit_volume) || Number(item.volume) || 0,
          total_volume: Number(item.total_volume) || 0,
          unit: item.unit || item.main_unit || 'kg',
          batch_no: item.batch_no || null,
          location: item.location || null,
          item_remark: item.item_remark || null,
          is_free_freight: item.is_free_freight || false,
          is_heat_preservation: item.is_heat_preservation || false,
          is_chartered: item.is_chartered || false,
          is_dangerous: item.is_dangerous || false,
        }
      }),
      other_fees: (form.other_fees || []).map(fee => ({
        rule_id: fee.rule_id,
        quantity: Number(fee.quantity) || 1,
      })),
      freight_rules: freightRules,
    }

    // 使用用户填写的发货单号，若未填写则由后端生成
    payload.order_no = form.delivery_order_no || null

    let response
    if (isEdit.value) {
      response = await axios.put(`/api/delivery-orders/${currentId.value}`, payload)
    } else {
      response = await axios.post('/api/delivery-orders', payload)
    }

    if (response.data?.success) {
      ElMessage.success(isEdit.value ? '更新成功' : '创建成功')
      dialogVisible.value = false
      fetchOrders(true)
    } else {
      ElMessage.error(response.data?.message || '操作失败')
    }
  } catch (error) {
    console.error('保存发货单失败:', error)
    const message = error.response?.data?.message || error.message || '操作失败'
    ElMessage.error(message)
  } finally {
    submitLoading.value = false
  }
}

// 重置表单
const resetForm = () => {
  form.customer_id = ''
  form.customer_name = ''
  form.customer_department_id = ''
  form.department = ''
  form.delivery_date = ''
  form.sales_person = ''
  form.sales_person_id = ''
  form.source_order_no = ''
  form.customer_contact = ''
  form.province = ''
  form.province_code = ''
  form.city = ''
  form.city_code = ''
  form.district = ''
  form.district_code = ''
  form.detail_address = ''
  form.contact_name = ''
  form.contact_phone = ''
  form.total_quantity = 0
  form.total_weight = 0
  form.freight_amount = 0
  form.packaging_fee = 0
  form.insurance_fee = 0
  form.upstairs_fee = 0
  form.remark = ''
  form.items = [{
    goods_name: '',
    quantity: 1,
    pieces: 1,
    unit_weight: 0,
    main_unit: '',
    batch_no: '',
    location: '',
    item_remark: ''
  }]
  // 默认选择常温车，如果没有则选择第一个可用车型
  const defaultVehicle = vehicleTypes.value.find(t => t.name === '常温车')
  form.special_vehicle_type_id = defaultVehicle ? defaultVehicle.id : (vehicleTypes.value.length > 0 ? vehicleTypes.value[0].id : null)
  form.other_fees = []
  customerDepartments.value = []
  customers.value = []
  cities.value = []
  districts.value = []
}

// 单文件上传进度处理
const handleSingleUploadProgress = (event) => {
  uploadProgress.value = Math.round(event.percent)
}

// 处理文件列表变化
const handleUploadChange = async (file, fileList) => {
  uploadFileList.value = fileList
  console.log('文件列表变化:', {
    fileName: file.name,
    fileStatus: file.status,
    totalFiles: fileList.length,
    fileResponse: file.response
  })

  // 不再在这里处理success状态，避免与on-success重复触发
  // handleOcrSuccess只由on-success回调触发
}

// 处理文件移除
const handleUploadRemove = (file, fileList) => {
  uploadFileList.value = fileList
  console.log('文件移除:', file.name, '剩余文件数:', fileList.length)
}

// OCR图片上传前验证
const beforeImageUpload = (file) => {
  const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg']
  const isAllowedType = allowedTypes.includes(file.type)
  if (!isAllowedType) {
    ElMessage.error('只支持 JPG、PNG 格式的图片')
    return false
  }

  const maxSize = 5 * 1024 * 1024 // 5MB
  const isLt5M = file.size < maxSize
  if (!isLt5M) {
    ElMessage.error('图片大小不能超过 5MB')
    return false
  }

  // 开始识别，显示加载状态
  isRecognizing.value = true
  console.log('开始上传并识别图片:', file.name)

  return true
}

// OCR识别成功处理 - 支持多图批量识别
const handleOcrSuccess = async (response, file) => {
  console.log('OCR识别成功:', response)
  uploadProgress.value = 100
  isRecognizing.value = false // 识别完成，关闭加载状态

  try {
    if (response.success) {
      // 检查是否是异步处理
      if (response.data.async) {
        // 异步处理，需要轮询获取结果
        ElMessage.info('图片已上传，正在进行识别处理...')
        pollOcrResult(response.data.job_id, file)
      } else {
        // 同步处理，添加到批量结果
        // 检查响应数据结构
        const recognitionResult = response.data.recognition_result || response.data
        const validationResult = response.data.validation || { valid: true, errors: [], warnings: [], calibration_fields: [] }
        
        // 获取置信度（可能在 recognition_result 中，也可能在 response.data 根级别）
        const confidence = recognitionResult.confidence || response.data.confidence || 0.85 // 默认85%
        
        // 将置信度添加到 recognitionResult
        recognitionResult.confidence = confidence

        console.log('识别结果数据:', recognitionResult)
        console.log('校验结果数据:', validationResult)
        console.log('置信度:', confidence)
        console.log('百度OCR原始数据:', response.data.baidu_ocr_raw)

        const result = {
          file: file,
          recognition_result: recognitionResult,
          validation: validationResult
        }

        // 添加到批量识别结果
        batchOcrResults.value.push(result)
        batchOcrFiles.value.push(file)

        console.log('批量识别结果:', batchOcrResults.value)

        // 检查是否所有图片都已识别完成
        await checkBatchOcrComplete()
      }
    } else {
      ElMessage.error(response.message || '识别失败')
    }
  } catch (error) {
    console.error('handleOcrSuccess 错误:', error)
    ElMessage.error('处理识别结果时出错: ' + error.message)
  }
}

// 处理单张图片识别结果（直接显示）
const handleSingleOcrResult = (response, file) => {
  uploadProgress.value = 100

  if (response.success) {
    const recognitionResult = response.data.recognition_result || response.data
    const validationResult = response.data.validation || { valid: true, errors: [], warnings: [], calibration_fields: [] }
    
    // 获取置信度（可能在 recognition_result 中，也可能在 response.data 根级别）
    const confidence = recognitionResult.confidence || response.data.confidence || 0.85 // 默认85%
    
    // 将置信度添加到 recognitionResult
    recognitionResult.confidence = confidence

    // 直接设置当前识别结果
    currentOcrResult.value = recognitionResult
    validation.value = validationResult

    // 初始化校准数据
    initCalibratedData()

    // 添加到文件列表
    batchOcrFiles.value.push(file)

    ElMessage.success('图片识别成功，请查看识别结果并继续下一步')

    // 如果需要校准，自动进入校准模式
    if (needsCalibration.value) {
      isCalibrationMode.value = true
      // 初始化多发货单校准数据（如果有多个发货单）
      if (batchOcrResults.value.length > 1 && groupedItemsByOrder.value.length > 1) {
        multiCalibratedData.value = groupedItemsByOrder.value.map(group => ({
          delivery_order_no: group.deliveryOrderNo,
          source_order_no: group.sourceOrderNo,
          customer_name: group.customerName,
          contact_person: group.contactPerson,
          contact_phone: group.contactPhone,
          detail_address: group.detailAddress,
          delivery_date: group.deliveryDate,
          sales_person: group.salesPerson,
          items: group.items.map(item => ({ ...item }))
        }))
      }
      ElMessage.warning('识别置信度较低，建议进行人工校准')
    }
  } else {
    ElMessage.error(response.message || '识别失败')
  }
}

// 检查批量识别是否完成，并进行数据一致性校验
const checkBatchOcrComplete = async () => {
  // 只要有识别结果就处理（单张或多张）
  if (batchOcrResults.value.length === 0) return

  console.log('检查批量识别完成:', {
    batchResultsLength: batchOcrResults.value.length,
    uploadFileListLength: uploadFileList.value.length
  })

  // 执行数据一致性校验
  const validationResult = validateBatchOcrConsistency()

  if (!validationResult.valid) {
    // 校验失败，显示错误并清空结果
    ElMessage.error({
      message: validationResult.message,
      duration: 5000,
      showClose: true
    })
    // 清空识别结果，让用户重新上传
    clearBatchOcrResults()
    return
  }

  // 合并所有识别结果
  await mergeBatchOcrResults()

  if (batchOcrResults.value.length === 1) {
    ElMessage.success('图片识别成功，请查看识别结果并继续下一步')
  } else {
    ElMessage.success(`成功识别 ${batchOcrResults.value.length} 张图片，已合并为一条发货单记录`)
  }

  // 如果需要校准，自动进入校准模式
  if (needsCalibration.value) {
    isCalibrationMode.value = true
    // 初始化多发货单校准数据（如果有多个发货单）
    if (batchOcrResults.value.length > 1 && groupedItemsByOrder.value.length > 1) {
      multiCalibratedData.value = groupedItemsByOrder.value.map(group => ({
        delivery_order_no: group.deliveryOrderNo,
        source_order_no: group.sourceOrderNo,
        customer_name: group.customerName,
        contact_person: group.contactPerson,
        contact_phone: group.contactPhone,
        detail_address: group.detailAddress,
        delivery_date: group.deliveryDate,
        sales_person: group.salesPerson,
        items: group.items.map(item => ({ ...item }))
      }))
    }
    ElMessage.warning('识别置信度较低，建议进行人工校准')
  }
}

// 数据一致性校验：验证发货单号、客户名称、发货时间是否一致
const validateBatchOcrConsistency = () => {
  try {
    if (batchOcrResults.value.length === 0) {
      return { valid: true, message: '', canMerge: false }
    }

    if (batchOcrResults.value.length === 1) {
      return { valid: true, message: '', canMerge: true }
    }

    // 标准化地址：移除多余空格、统一标点符号
    const normalizeAddress = (addr) => {
      if (!addr || typeof addr !== 'string') return ''
      return addr
        .replace(/[\s\u3000]+/g, '') // 移除所有空格（包括全角空格）
        .replace(/[，,]/g, '') // 移除逗号
        .replace(/[。.]/g, '') // 移除句号
        .toLowerCase() // 转为小写
    }

    // 标准化日期：支持多种格式，统一转为 YYYY-MM-DD
    const normalizeDate = (dateStr) => {
      if (!dateStr || typeof dateStr !== 'string') return ''
      const s = dateStr.trim()
      // YYYY-MM-DD / YYYY/MM/DD / YYYY.MM.DD
      let m = s.match(/(\d{4})[-/.年/](\d{1,2})[-/.月/](\d{1,2})/)
      if (m) {
        const y = m[1]
        const month = String(m[2]).padStart(2, '0')
        const day = String(m[3]).padStart(2, '0')
        return `${y}-${month}-${day}`
      }
      // MM-DD-YYYY / MM/DD/YYYY / MM.DD.YYYY
      m = s.match(/(\d{1,2})[-/.月](\d{1,2})[-/.日](\d{4})/)
      if (m) {
        const month = String(m[1]).padStart(2, '0')
        const day = String(m[2]).padStart(2, '0')
        const y = m[3]
        return `${y}-${month}-${day}`
      }
      // 纯数字 YYYYMMDD
      m = s.match(/^(\d{4})(\d{2})(\d{2})$/)
      if (m) {
        return `${m[1]}-${m[2]}-${m[3]}`
      }
      return s
    }

    // 查找第一个有完整信息的图片作为基准
    let baseIndex = 0
    let baseResult = batchOcrResults.value[0].recognition_result?.delivery_order || {}
    let baseAddress = (baseResult?.detail_address || baseResult?.address || '').trim()
    let baseContactPerson = (baseResult?.contact_person || '').trim()
    let baseContactPhone = (baseResult?.contact_phone || '').trim()

    // 计算信息完整度分数
    const calculateCompleteness = (result) => {
      let score = 0
      if (result?.detail_address || result?.address) score += 3
      if (result?.contact_person) score += 2
      if (result?.contact_phone) score += 2
      if (result?.customer_name) score += 1
      return score
    }

    // 找信息最完整的图片作为基准
    let maxCompleteness = calculateCompleteness(baseResult)
    for (let i = 1; i < batchOcrResults.value.length; i++) {
      const result = batchOcrResults.value[i].recognition_result?.delivery_order || {}
      const completeness = calculateCompleteness(result)
      if (completeness > maxCompleteness) {
        maxCompleteness = completeness
        baseIndex = i
        baseResult = result
        baseAddress = (result?.detail_address || result?.address || '').trim()
        baseContactPerson = (result?.contact_person || '').trim()
        baseContactPhone = (result?.contact_phone || '').trim()
      }
    }

    const baseDate = normalizeDate(baseResult?.delivery_date?.trim() || '')
    const normalizedBaseAddress = normalizeAddress(baseAddress)

    console.log('验证一致性 - 基准数据:', {
      baseIndex,
      baseDate,
      baseAddress,
      normalizedBaseAddress,
      baseContactPerson,
      baseContactPhone,
      rawBaseResult: baseResult
    })

    // 检查所有结果是否一致
    for (let i = 1; i < batchOcrResults.value.length; i++) {
      const currentResult = batchOcrResults.value[i].recognition_result?.delivery_order || {}
      const currentDate = normalizeDate(currentResult?.delivery_date?.trim() || '')
      const currentAddress = (currentResult?.detail_address || currentResult?.address || '').trim()
      const currentContactPerson = (currentResult?.contact_person || '').trim()
      const currentContactPhone = (currentResult?.contact_phone || '').trim()

      // 校验发货日期（必须完全一致）
      if (baseDate !== currentDate) {
        return {
          valid: false,
          canMerge: false,
          message: '因发货日期不一致，无法合并发货单',
          diffField: '发货日期'
        }
      }

      // 校验收货地址（标准化后比较，允许部分匹配）
      const normalizedCurrentAddress = normalizeAddress(currentAddress)

      // 如果两个地址都为空，视为一致
      if (!normalizedBaseAddress && !normalizedCurrentAddress) {
        console.log('地址验证通过：两个地址都为空')
      }
      // 如果基准有地址，当前没有，允许合并（使用基准地址）
      else if (normalizedBaseAddress && !normalizedCurrentAddress) {
        console.log('地址验证通过：当前图片无地址，使用基准地址', {
          baseAddress,
          currentAddress
        })
      }
      // 如果基准没有地址，当前有地址，更新基准
      else if (!normalizedBaseAddress && normalizedCurrentAddress) {
        console.log('地址验证通过：基准图片无地址，使用当前地址', {
          baseAddress,
          currentAddress
        })
      }
      // 如果都不为空，进行相似度比较（允许80%的相似度）
      else if (normalizedBaseAddress !== normalizedCurrentAddress) {
        // 计算相似度（简单的包含关系检查）
        const isSimilar = normalizedBaseAddress.includes(normalizedCurrentAddress) ||
                         normalizedCurrentAddress.includes(normalizedBaseAddress) ||
                         normalizedBaseAddress === normalizedCurrentAddress

        if (!isSimilar) {
          console.log('地址不匹配:', {
            baseAddress,
            currentAddress,
            normalizedBaseAddress,
            normalizedCurrentAddress
          })
          return {
            valid: false,
            canMerge: false,
            message: '因收货地址不一致，无法合并发货单',
            diffField: '收货地址'
          }
        } else {
          console.log('地址相似度通过:', { normalizedBaseAddress, normalizedCurrentAddress })
        }
      }

      // 校验联系人信息（移除空格后比较，允许部分为空）
      const normalizeContact = (person, phone) => {
        return (person || '').replace(/\s+/g, '') + (phone || '').replace(/\s+/g, '')
      }
      const baseContact = normalizeContact(baseContactPerson, baseContactPhone)
      const currentContact = normalizeContact(currentContactPerson, currentContactPhone)

      console.log(`验证第${i}张图片:`, {
        currentDate,
        currentAddress,
        normalizedCurrentAddress,
        currentContactPerson,
        currentContactPhone,
        baseContact,
        currentContact,
        isDateMatch: baseDate === currentDate,
        isAddressMatch: normalizedBaseAddress === normalizedCurrentAddress,
        isContactMatch: baseContact === currentContact
      })

      // 如果两个联系人都为空，视为一致
      if (!baseContact && !currentContact) {
        console.log('联系人验证通过：两个联系人都为空')
      }
      // 如果基准有联系人，当前没有，允许合并
      else if (baseContact && !currentContact) {
        console.log('联系人验证通过：当前图片无联系人，使用基准联系人')
      }
      // 如果基准没有联系人，当前有，允许合并
      else if (!baseContact && currentContact) {
        console.log('联系人验证通过：基准图片无联系人，使用当前联系人')
      }
      // 如果都有联系人，进行比较
      else if (baseContact !== currentContact) {
        console.log('联系人不匹配:', {
          baseContactPerson,
          baseContactPhone,
          currentContactPerson,
          currentContactPhone,
          baseContact,
          currentContact
        })
        return {
          valid: false,
          canMerge: false,
          message: '因联系人信息不一致，无法合并发货单',
          diffField: '联系人信息'
        }
      } else {
        console.log('联系人验证通过：信息一致')
      }
    }

    // 三个字段都一致，可以合并（发货单号可以不同）
    return { valid: true, message: '', canMerge: true }
  } catch (error) {
    console.error('数据一致性校验出错:', error)
    return { valid: true, message: '', canMerge: true }
  }
}

// 合并多张图片的识别结果
const mergeBatchOcrResults = async () => {
  try {
    if (batchOcrResults.value.length === 0) return

    console.log('合并识别结果:', batchOcrResults.value)

    // 计算信息完整度分数
    const calculateCompleteness = (result) => {
      let score = 0
      const deliveryOrder = result?.delivery_order || {}
      if (deliveryOrder.detail_address || deliveryOrder.address) score += 3
      if (deliveryOrder.contact_person) score += 2
      if (deliveryOrder.contact_phone) score += 2
      if (deliveryOrder.customer_name) score += 1
      if (deliveryOrder.delivery_order_no) score += 1
      if (deliveryOrder.source_order_no) score += 1
      return score
    }

    // 找信息最完整的图片作为基准
    let bestIndex = 0
    let bestResult = batchOcrResults.value[0].recognition_result || {}
    let maxCompleteness = calculateCompleteness(bestResult)

    for (let i = 1; i < batchOcrResults.value.length; i++) {
      const result = batchOcrResults.value[i].recognition_result || {}
      const completeness = calculateCompleteness(result)
      if (completeness > maxCompleteness) {
        maxCompleteness = completeness
        bestIndex = i
        bestResult = result
      }
    }

    console.log('选择信息最完整的图片作为基准:', { bestIndex, maxCompleteness, bestResult })

    // 以信息最完整的图片为基础
    const mergedItems = [...(bestResult.items || [])]
    let totalConfidence = bestResult.confidence || 0

    // 合并其他图片的商品明细
    for (let i = 0; i < batchOcrResults.value.length; i++) {
      if (i === bestIndex) continue // 跳过基准图片
      const result = batchOcrResults.value[i].recognition_result || {}
      if (result.items && result.items.length > 0) {
        mergedItems.push(...result.items)
      }
      totalConfidence += (result.confidence || 0)
    }

    // 计算平均置信度
    const avgConfidence = totalConfidence / batchOcrResults.value.length

    // 构建合并后的结果，使用信息最完整的发货单信息
    currentOcrResult.value = {
      ...bestResult,
      items: mergedItems,
      confidence: avgConfidence,
      batch_count: batchOcrResults.value.length,
      raw_text: batchOcrResults.value.map(r => r.recognition_result?.raw_text || []).flat()
    }

    // 合并校验信息
    validation.value = {
      valid: true,
      errors: [],
      warnings: batchOcrResults.value.map(r => r.validation?.warnings || []).flat(),
      calibration_fields: batchOcrResults.value.map(r => r.validation?.calibration_fields || []).flat()
    }

    console.log('合并后结果:', currentOcrResult.value)

    // 初始化校准数据
    initCalibratedData()

    // 强制视图更新
    await nextTick()
    console.log('视图已更新，currentOcrResult:', currentOcrResult.value)
  } catch (error) {
    console.error('合并识别结果出错:', error)
    ElMessage.error('处理识别结果时出错: ' + error.message)
  }
}

// 清空批量识别结果
const clearBatchOcrResults = () => {
  batchOcrResults.value = []
  batchOcrFiles.value = []
  uploadFileList.value = []
  currentOcrResult.value = null
  if (uploadRef.value) {
    uploadRef.value.clearFiles()
  }
}

// 继续上传更多图片
const continueUploadMore = () => {
  // 不清空已有识别结果，只是回到上传区域
  currentOcrResult.value = null
  isCalibrationMode.value = false
  uploadProgress.value = 0
  ElMessage.info('请继续上传更多图片，系统会自动合并识别结果')
}

// 轮询获取OCR识别结果（异步处理）- 支持批量
const pollOcrResult = async (jobId, file) => {
  isRecognizing.value = true
  const maxAttempts = 30 // 最多轮询30次
  let attempts = 0

  const poll = async () => {
    try {
      const response = await axios.get('/api/ocr/recognition-result', {
        params: { job_id: jobId }
      })

      if (response.data.success) {
        if (response.data.data.status === 'completed') {
          // 识别完成，添加到批量结果
          const result = {
            file: file,
            recognition_result: response.data.data.recognition_result,
            validation: response.data.data.validation || { valid: true, errors: [], warnings: [], calibration_fields: [] }
          }
          
          batchOcrResults.value.push(result)
          batchOcrFiles.value.push(file)
          
          // 检查是否所有图片都已识别完成
          checkBatchOcrComplete()
          
          isRecognizing.value = false
          return
        } else if (response.data.data.status === 'processing') {
          // 仍在处理中，继续轮询
          attempts++
          if (attempts < maxAttempts) {
            setTimeout(poll, 1000) // 每秒轮询一次
          } else {
            isRecognizing.value = false
            ElMessage.error('识别超时，请重试')
          }
        }
      } else {
        isRecognizing.value = false
        ElMessage.error(response.data.message || '获取识别结果失败')
      }
    } catch (error) {
      isRecognizing.value = false
      ElMessage.error('获取识别结果失败：' + (error.message || '未知错误'))
    }
  }

  poll()
}

// OCR识别失败处理
const handleOcrError = (error, file, fileList) => {
  console.error('OCR识别失败:', error)
  uploadProgress.value = 0
  isRecognizing.value = false
  
  // 尝试解析错误信息
  let errorMessage = '图片上传或识别失败'
  if (error?.message) {
    errorMessage = error.message
  } else if (typeof error === 'string') {
    errorMessage = error
  } else if (error?.status === 500) {
    errorMessage = '服务器内部错误，请稍后重试'
  }
  
  ElMessage.error(errorMessage)
}

// 初始化校准数据
const initCalibratedData = () => {
  const result = currentOcrResult.value
  if (!result) return

  // 初始化发货单信息
  calibratedData.delivery_date = result.delivery_order?.delivery_date || ''
  calibratedData.delivery_order_no = result.delivery_order?.delivery_order_no || ''
  calibratedData.source_order_no = result.delivery_order?.source_order_no || ''
  calibratedData.sales_person = result.delivery_order?.sales_person || ''
  calibratedData.customer_name = result.delivery_order?.customer_name || ''
  calibratedData.contact_person = result.delivery_order?.contact_person || ''
  calibratedData.contact_phone = result.delivery_order?.contact_phone || ''
  calibratedData.detail_address = result.delivery_order?.detail_address || ''

  // 初始化商品明细 - 统一字段格式，quantity 字段本身就是总重量(kg)
  calibratedData.items = (result.items || []).map(item => {
    const unitWeight = parseFloat(item.unit_weight) || 0
    const pieces = parseInt(item.pieces) || parseInt(item.packages) || 1
    // quantity 字段本身就是总重量(kg)，优先使用；否则用 total_weight；最后回退 unit_weight × pieces
    const quantity = parseFloat(item.quantity) || parseFloat(item.total_weight) || (unitWeight * pieces)
    return {
      goods_name: item.goods_name || item.product_name || item.name || '',
      unit_weight: unitWeight,
      pieces: pieces,
      quantity: quantity,
      unit: item.unit || 'kg',
      is_free_freight: item.is_free_freight || false,
      batch_no: item.batch_no || '',
      location: item.location || ''
    }
  })

  // 如果没有商品，添加一个空商品
  if (calibratedData.items.length === 0) {
    addCalibratedItem()
  }
}

// 切换校准模式
const toggleCalibrationMode = () => {
  isCalibrationMode.value = !isCalibrationMode.value

  // 如果进入校准模式且有多张图片，初始化多发货单校准数据
  if (isCalibrationMode.value && batchOcrResults.value.length > 1) {
    // 使用 groupedItemsByOrder 的数据初始化 multiCalibratedData
    multiCalibratedData.value = groupedItemsByOrder.value.map(group => ({
      delivery_order_no: group.deliveryOrderNo,
      source_order_no: group.sourceOrderNo,
      customer_name: group.customerName,
      contact_person: group.contactPerson,
      contact_phone: group.contactPhone,
      detail_address: group.detailAddress,
      delivery_date: group.deliveryDate,
      sales_person: group.salesPerson,
      items: group.items.map(item => ({ ...item }))
    }))
  }
}

// 添加校准商品项
const addCalibratedItem = () => {
  calibratedData.items.push({
    goods_name: '',
    unit_weight: 0,
    pieces: 1,
    quantity: 0,
    unit: 'kg',
    is_free_freight: false
  })
}

// 重新计算校准数据的数量（quantity 字段本身就是总重量kg）
const recalculateCalibratedQuantity = () => {
  calibratedData.items.forEach(item => {
    const unitWeight = parseFloat(item.unit_weight) || 0
    const pieces = parseInt(item.pieces) || 1
    // 优先使用已有的 quantity/total_weight，否则用 unit_weight × pieces 兜底
    item.quantity = parseFloat(item.quantity) || parseFloat(item.total_weight) || (unitWeight * pieces)
  })
}

// 移除校准商品项
const removeCalibratedItem = (index) => {
  calibratedData.items.splice(index, 1)
  if (calibratedData.items.length === 0) {
    addCalibratedItem()
  }
}

// 清空OCR结果
const clearOcrResult = () => {
  clearBatchOcrResults()
  validation.value = { valid: true, errors: [], warnings: [], calibration_fields: [] }
  isCalibrationMode.value = false
  uploadProgress.value = 0
  // 清除草稿数据
  clearOcrDraft()
}

// ========== OCR 草稿数据管理 ==========

// 保存OCR草稿数据
const saveOcrDraft = () => {
  if (!currentOcrResult.value) return
  
  const draftData = {
    timestamp: Date.now(),
    ocrResult: currentOcrResult.value,
    calibratedData: { ...calibratedData },
    validation: { ...validation.value },
    isCalibrationMode: isCalibrationMode.value,
    batchResults: batchOcrResults.value,
    batchFiles: batchOcrFiles.value
  }
  
  localStorage.setItem(OCR_DRAFT_KEY, JSON.stringify(draftData))
}

// 加载OCR草稿数据
const loadOcrDraft = () => {
  try {
    const stored = localStorage.getItem(OCR_DRAFT_KEY)
    if (!stored) return null
    
    const draft = JSON.parse(stored)
    
    // 检查是否过期
    if (Date.now() - draft.timestamp > OCR_DRAFT_EXPIRY) {
      clearOcrDraft()
      return null
    }
    
    return draft
  } catch (e) {
    console.error('加载OCR草稿失败:', e)
    return null
  }
}

// 清除OCR草稿数据
const clearOcrDraft = () => {
  localStorage.removeItem(OCR_DRAFT_KEY)
  ocrDraftData.value = null
}

// 检查是否存在未完成的OCR草稿
const checkOcrDraft = () => {
  const draft = loadOcrDraft()
  if (draft && draft.ocrResult) {
    ocrDraftData.value = draft
    showOcrDraftDialog.value = true
    return true
  }
  return false
}

// 继续编辑草稿
const continueOcrDraft = () => {
  if (!ocrDraftData.value) return
  
  const draft = ocrDraftData.value
  
  // 恢复数据
  currentOcrResult.value = draft.ocrResult
  Object.assign(calibratedData, draft.calibratedData)
  validation.value = draft.validation
  isCalibrationMode.value = draft.isCalibrationMode
  batchOcrResults.value = draft.batchResults || []
  batchOcrFiles.value = draft.batchFiles || []
  
  // 关闭对话框并打开上传弹窗
  showOcrDraftDialog.value = false
  uploadDialogVisible.value = true
  
  ElMessage.success('已恢复上次编辑的数据')
}

// 重新上传（清除草稿）
const restartOcrUpload = () => {
  clearOcrDraft()
  clearBatchOcrResults()
  showOcrDraftDialog.value = false
  uploadDialogVisible.value = true
  
  ElMessage.info('已清除历史数据，请重新上传图片')
}

// 在对话框关闭时保存草稿
const handleUploadDialogClose = () => {
  if (currentOcrResult.value) {
    saveOcrDraft()
  }
}

// 确认OCR结果并填充到表单
const confirmOcrAndFill = async () => {
  // 关闭上传弹窗
  uploadDialogVisible.value = false

  // 打开新增发货单弹窗
  showAddDialog()

  // 使用校准数据或原始识别数据填充表单
  const dataToFill = isCalibrationMode.value ? calibratedData : currentOcrResult.value.delivery_order
  const itemsToFill = isCalibrationMode.value ? calibratedData.items : currentOcrResult.value.items

  // 填充发货单基本信息
  if (dataToFill.delivery_date) form.delivery_date = dataToFill.delivery_date
  if (dataToFill.delivery_order_no) form.delivery_order_no = dataToFill.delivery_order_no
  if (dataToFill.source_order_no) form.source_order_no = dataToFill.source_order_no
  if (dataToFill.sales_person) form.sales_person = dataToFill.sales_person
  if (dataToFill.contact_person) form.contact_person = dataToFill.contact_person
  if (dataToFill.contact_phone) form.contact_phone = dataToFill.contact_phone
  if (dataToFill.detail_address) form.detail_address = dataToFill.detail_address

  // 处理省市区信息 - OCR识别返回的是中文名称，需要转换为编码
  // 注意：dataToFill 中可能只有 detail_address 包含完整地址
  let provinceName = dataToFill.province || ''
  let cityName = dataToFill.city || ''
  let districtName = dataToFill.district || ''
  const detailAddress = dataToFill.detail_address || ''

  console.log('[OCR填充] 原始地址信息:', {
    province: provinceName,
    city: cityName,
    district: districtName,
    detail_address: detailAddress
  })

  // 如果省市区信息不完整，尝试从详细地址中解析
  if (!provinceName || !cityName || !districtName) {
    const parsedAddress = parseAddress(detailAddress)
    console.log('[OCR填充] 从详细地址解析结果:', parsedAddress)

    if (!provinceName && parsedAddress.province) {
      provinceName = parsedAddress.province.name
      form.province_code = parsedAddress.province.code
    }
    if (!cityName && parsedAddress.city) {
      cityName = parsedAddress.city.name
      form.city_code = parsedAddress.city.code
    }
    if (!districtName && parsedAddress.district) {
      districtName = parsedAddress.district.name
      form.district_code = parsedAddress.district.code
    }

    // 如果解析成功，更新详细地址（去除省市区部分）
    if (parsedAddress.detail_address) {
      form.detail_address = parsedAddress.detail_address
    }
  }

  // 填充中文名称
  if (provinceName) form.province = provinceName
  if (cityName) form.city = cityName
  if (districtName) form.district = districtName

  // 标准化名称并转换为编码（处理"北京市"->"北京"等）
  if (provinceName && !form.province_code) {
    form.province_code = getRegionCodeByName(provinceName)
    console.log('[OCR填充] 省份编码:', provinceName, '->', form.province_code)
  }
  if (cityName && !form.city_code) {
    // "市辖区"等无意义名称不转换
    if (!['市辖区', '辖区', '县', '市'].includes(cityName)) {
      form.city_code = getRegionCodeByName(cityName)
      console.log('[OCR填充] 城市编码:', cityName, '->', form.city_code)
    }
  }
  if (districtName && !form.district_code) {
    form.district_code = getRegionCodeByName(districtName)
    console.log('[OCR填充] 区县编码:', districtName, '->', form.district_code)
  }

  // 直辖市特殊处理：如果城市编码为空，但省份编码是直辖市，使用市级编码
  if (!form.city_code && form.province_code) {
    const directCityPrefixes = ['11', '12', '31', '50']
    const prefix = form.province_code.substring(0, 2)
    if (directCityPrefixes.includes(prefix)) {
      form.city_code = prefix + '0100'
      console.log('[OCR填充] 直辖市市级编码:', form.city_code)
    }
  }

  // 处理客户名称 - 根据名称匹配客户ID
  if (dataToFill.customer_name) {
    form.customer_name = dataToFill.customer_name
    await matchCustomerByName(dataToFill.customer_name)
  }

  // 填充商品明细 - 统一字段格式
  if (itemsToFill && itemsToFill.length > 0) {
    form.items = itemsToFill.map(item => ({
      goods_name: item.goods_name || item.product_name || item.name || '',
      unit_weight: parseFloat(item.unit_weight) || 0,
      pieces: parseInt(item.pieces) || parseInt(item.packages) || 1,
      quantity: parseInt(item.quantity) || parseInt(item.qty) || 1,
      unit: item.unit || 'kg',
      is_free_freight: item.is_free_freight || false,
      batch_no: item.batch_no || '',
      location: item.location || ''
    }))
  }

  // 计算总重量、总数量和运费
  recalculateTotals()

  ElMessage.success('识别结果已填充到表单，请核对后保存')

  // 清空OCR结果，准备下次使用
  clearOcrResult()
}

// 根据客户名称匹配客户ID并填充相关信息
const matchCustomerByName = async (customerName) => {
  if (!customerName) return

  try {
    // 获取所有客户
    const allCustomers = getCustomersFromStorage()
    const keyword = customerName.toLowerCase()

    // 1. 精确匹配
    let matchedCustomer = allCustomers.find(c =>
      c.customer_name.toLowerCase() === keyword
    )

    // 2. 模糊匹配 - 如果精确匹配失败
    if (!matchedCustomer) {
      // 2.1 包含匹配（OCR名称包含在系统客户名中）
      matchedCustomer = allCustomers.find(c =>
        c.customer_name.toLowerCase().includes(keyword)
      )

      // 2.2 反向包含匹配（系统客户名包含在OCR名称中）
      if (!matchedCustomer) {
        matchedCustomer = allCustomers.find(c =>
          keyword.includes(c.customer_name.toLowerCase())
        )
      }
    }

    if (matchedCustomer) {
      // 匹配成功，设置客户ID并触发客户变更处理
      form.customer_id = matchedCustomer.id
      customers.value = [matchedCustomer] // 设置客户选项，确保下拉框能显示

      // 填充客户相关信息
      let sales_person_id = ''
      let sales_person = ''
      if (matchedCustomer.departments && matchedCustomer.departments.length > 0) {
        const dept = matchedCustomer.departments[0]
        sales_person_id = dept.sales_person_id || matchedCustomer.sales_person_id || ''
        sales_person = dept.sales_person || matchedCustomer.sales_person || ''
      } else {
        sales_person_id = matchedCustomer.sales_person_id || ''
        sales_person = matchedCustomer.sales_person || ''
      }

      // 填充表单
      form.customer_name = matchedCustomer.customer_name
      form.contact_person = matchedCustomer.contact_person || form.contact_person
      form.contact_phone = matchedCustomer.contact_phone || form.contact_phone
      form.sales_person_id = sales_person_id
      form.sales_person = sales_person

      // 填充地址信息
      if (matchedCustomer.province) {
        form.province = matchedCustomer.province
        form.city = matchedCustomer.city || ''
        form.district = matchedCustomer.district || ''
        form.detail_address = matchedCustomer.detail_address || form.detail_address

        // 加载城市和区县选项
        const province = provinces.value.find(p => p.name === matchedCustomer.province)
        if (province) {
          await fetchCities(province.code)
          if (matchedCustomer.city) {
            const city = cities.value.find(c => c.name === matchedCustomer.city)
            if (city) {
              await fetchDistricts(city.code)
            }
          }
        }
      }

      ElMessage.success(`已自动匹配客户：${matchedCustomer.customer_name}`)
    } else {
      // 匹配失败，提示用户手动选择
      ElMessage.warning(`未找到匹配的客户：${customerName}，请手动选择`)
      // 加载所有客户供用户选择
      await searchCustomers('')
    }
  } catch (error) {
    console.error('客户匹配失败:', error)
    ElMessage.error('客户匹配失败，请手动选择')
  }
}

// 监听地址和车型变化，重新计算运费
watch(() => [form.province, form.city, form.district, form.special_vehicle_type_id, form.total_weight], async () => {
  if (form.province && form.city && form.special_vehicle_type_id) {
    form.freight_amount = await calculateFreightAsync()
  }
}, { immediate: false })

onMounted(() => {
  fetchOrders()
  // fetchCustomers() // 客户管理模块已移除
  fetchProvinces()
  fetchVehicleTypes()
  loadOtherFeeRulesV2()
  loadEmployees()
  
  // 检测窗口大小，判断是否为移动端
  const checkMobile = () => {
    isMobile.value = window.innerWidth < 768
  }
  checkMobile()
  window.addEventListener('resize', checkMobile)
})
</script>

<style scoped>
.orders-page {
  padding: 20px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.page-header h2 {
  margin: 0;
  font-size: 20px;
  font-weight: 600;
  color: #1f2329;
}

.search-card {
  margin-bottom: 20px;
}

.search-card :deep(.el-card__body) {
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
  flex-wrap: nowrap;
  gap: 6px;
}

.search-bar .search-btns {
  margin-left: auto;
  display: flex;
  align-items: center;
  gap: 8px;
}

.search-bar .date-row {
  flex-wrap: nowrap;
}

.search-bar .date-row .filter-form {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  justify-content: flex-start;
  width: 100%;
  gap: 12px;
}

.search-bar .date-row .filter-form :deep(.el-form-item) {
  flex: none;
  min-width: auto;
  margin: 0;
}

.search-bar .date-row .filter-form :deep(.el-form-item__label) {
  white-space: nowrap;
}

.search-bar .date-row .quick-date-item {
  flex: none;
}

.search-bar .date-row .search-btns {
  margin-left: auto;
  margin-right: 0 !important;
  flex: none;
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

@media screen and (max-width: 992px) {
  .search-bar .date-row .filter-form {
    flex-wrap: wrap;
    justify-content: flex-start;
  }

  .search-bar .date-row .filter-form :deep(.el-form-item) {
    flex: 0 0 auto;
  }

  .search-bar .date-row .quick-date-item {
    flex: 0 0 100%;
  }

  .search-bar .date-row .quick-date-btns {
    flex-wrap: nowrap;
    justify-content: flex-start;
  }

  .search-bar .date-row .search-btns {
    margin-left: 0;
    margin-top: 8px;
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
    flex-wrap: wrap;
  }

  .search-bar .quick-date-btns .el-button {
    flex: 1;
    min-width: 0;
  }

  .search-bar .date-row .search-btns {
    margin-left: 0;
  }
}

.table-card {
  margin-bottom: 20px;

  .table-wrapper {
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
  }

  .data-table {
    font-size: 13px;

    :deep(.el-table__header) {
      th {
        background-color: #f5f7fa !important;
        font-weight: 600;
        color: #606266;
        border-bottom: 1px solid #e4e7ed;

        .cell {
          line-height: 20px;
        }
      }
    }

    :deep(.el-table__row) {
      transition: background-color 0.2s;

      &:hover {
        background-color: #f5f7fa !important;
      }

      td {
        border-bottom: 1px solid #ebeef5;
      }

      &:nth-child(even) {
        background-color: #fafafa;
      }
    }

    .amount-cell {
      font-family: 'Microsoft YaHei', sans-serif;
      color: #606266;

      &.total {
        color: #f56c6c;
        font-weight: 600;
      }
    }
  }
}

.pagination {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}

.order-form {
  padding: 8px 12px 6px;
  min-height: 150px;
  overflow: hidden;
}

.order-dialog {
  :deep(.el-dialog) {
    max-width: 1200px;
    width: 80% !important;
  }

  :deep(.el-dialog__body) {
    padding: 16px;
    max-height: 80vh;
    overflow-y: auto;
  }

  :deep(.el-dialog__footer) {
    padding: 10px 16px;
    border-top: 1px solid #e4e7ed;
  }
}

@media (max-width: 768px) {
  .order-dialog {
    :deep(.el-dialog) {
      width: 100% !important;
      margin: 0 !important;
    }

    :deep(.el-dialog__body) {
      padding: 12px;
    }
  }
}

.address-row {
  width: 100%;
}

.items-section {
  margin-bottom: 8px;
}

.items-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
  font-weight: 500;
}

.other-fees-section {
  margin-top: 10px;
}

.other-fees-section .section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
  font-size: 14px;
  color: #606266;
}

.other-fees-section .empty-fees {
  padding: 20px 0;
}

/* 优化后的表单样式 */
.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin: 20px 16px 12px 16px;
  padding: 10px 12px;
  border-bottom: 1px solid #e4e7ed;
}

.section-header:first-child {
  margin-top: 8px;
}

/* 带背景的板块标题 */
.section-header.with-bg {
  background: transparent;
  border-radius: 0;
  border: none;
  border-bottom: 1px solid #e4e7ed;
  margin-bottom: 12px;
  margin-top: 16px;
}

.section-title {
  font-size: 16px;
  font-weight: 600;
  color: #1f2329;
  position: relative;
  padding-left: 12px;
}

.section-title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 4px;
  height: 16px;
  background: #409EFF;
  border-radius: 2px;
}

.section-subtitle {
  font-size: 13px;
  color: #8f959e;
  font-weight: 400;
}

.form-item-required :deep(.el-form-item__label)::before {
  content: '*';
  color: #f56c6c;
  margin-right: 4px;
}

.form-select,
.form-input,
.form-date-picker {
  width: 100%;
}

.vehicle-select-item :deep(.el-form-item__content) {
  display: flex;
  align-items: center;
}

.vehicle-select-wrapper {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
}

.vehicle-select-wrapper .form-select {
  flex: 1;
  min-width: 200px;
}

.selected-vehicle-info {
  padding: 6px 12px;
  background-color: #f0f9ff;
  border-left: 3px solid #1890ff;
  border-radius: 4px;
  font-size: 13px;
  color: #096dd9;
  white-space: nowrap;
  flex-shrink: 0;
}

@media (max-width: 768px) {
  .vehicle-select-wrapper {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
  
  .vehicle-select-wrapper .form-select {
    width: 100%;
  }
  
  .selected-vehicle-info {
    width: 100%;
  }
}

.form-date-picker :deep(.el-input__wrapper) {
  width: 100%;
}

/* 上传成功提示和下一步操作区域 */
.upload-success-section {
  margin-top: 20px;
  padding: 20px;
  background: linear-gradient(135deg, #f0f9ff 0%, #e6f7ff 100%);
  border-radius: 12px;
  border: 1px solid #91d5ff;
}

.upload-success-alert {
  margin-bottom: 20px;
}

.upload-success-alert :deep(.el-alert__title) {
  font-size: 15px;
  font-weight: 500;
}

.next-step-actions {
  display: flex;
  justify-content: center;
  gap: 16px;
  flex-wrap: wrap;
}

.next-step-btn {
  min-width: 180px;
  height: 48px;
  font-size: 16px;
  font-weight: 600;
  box-shadow: 0 4px 12px rgba(64, 158, 255, 0.3);
  transition: all 0.3s ease;
}

.next-step-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(64, 158, 255, 0.4);
}

.next-step-btn .el-icon {
  margin-right: 8px;
  font-size: 18px;
}

.calibrate-btn {
  min-width: 140px;
  height: 48px;
  font-size: 15px;
  font-weight: 500;
}

.calibrate-btn .el-icon {
  margin-right: 6px;
  font-size: 16px;
}

.continue-upload-btn {
  min-width: 160px;
  height: 48px;
  font-size: 15px;
  font-weight: 500;
  background-color: #f4f4f5;
  border-color: #dcdfe6;
  color: #606266;
}

.continue-upload-btn:hover {
  background-color: #e9e9eb;
  border-color: #c0c4cc;
  color: #606266;
}

.continue-upload-btn .el-icon {
  margin-right: 6px;
  font-size: 16px;
}

@media (max-width: 768px) {
  .next-step-actions {
    flex-direction: column;
    align-items: center;
  }

  .next-step-btn,
  .calibrate-btn,
  .continue-upload-btn {
    width: 100%;
    max-width: 300px;
  }
}

/* OCR 草稿恢复对话框样式 */
.ocr-draft-dialog :deep(.el-dialog__header) {
  text-align: center;
  padding: 20px;
  border-bottom: 1px solid #e4e7ed;
}

.ocr-draft-dialog :deep(.el-dialog__title) {
  font-size: 18px;
  font-weight: 600;
  color: #303133;
}

.ocr-draft-dialog :deep(.el-dialog__body) {
  padding: 30px 24px;
}

.ocr-draft-dialog :deep(.el-dialog__footer) {
  padding: 16px 24px 24px;
  border-top: 1px solid #e4e7ed;
}

.draft-dialog-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.draft-icon {
  margin-bottom: 16px;
  padding: 16px;
  background: #fdf6ec;
  border-radius: 50%;
}

.draft-message {
  margin-bottom: 20px;
}

.draft-message .main-text {
  font-size: 16px;
  font-weight: 500;
  color: #303133;
  margin: 0 0 8px 0;
}

.draft-message .sub-text {
  font-size: 14px;
  color: #909399;
  margin: 0;
}

.draft-info {
  width: 100%;
  margin-top: 8px;
  padding: 12px;
  background: #f5f7fa;
  border-radius: 8px;
}

.draft-dialog-footer {
  display: flex;
  justify-content: center;
  gap: 16px;
}

.draft-dialog-footer .el-button {
  min-width: 120px;
  padding: 12px 24px;
}

.draft-dialog-footer .el-button--primary {
  font-weight: 500;
}

/* OCR上传弹窗样式 */
.ocr-dialog :deep(.el-dialog__body) {
  padding: 20px;
  max-height: 70vh;
  overflow-y: auto;
}

.ocr-upload-section {
  min-height: 300px;
}

.multi-upload-area {
  margin-bottom: 20px;
}

.multi-upload-area .el-upload {
  width: 100%;
}

.multi-upload-area .el-upload-dragger {
  width: 100%;
  padding: 40px 20px;
}

.multi-upload-area.with-result .el-upload-dragger {
  padding: 20px;
  min-height: 100px;
}

.multi-upload-area.with-result :deep(.el-upload-list) {
  max-height: 150px;
  overflow-y: auto;
}

.upload-area-header {
  margin-bottom: 12px;
  padding: 0 4px;
}

.upload-area-header h4 {
  margin: 0 0 4px 0;
  font-size: 14px;
  color: #303133;
  font-weight: 600;
}

.upload-area-header .upload-hint {
  margin: 0;
  font-size: 12px;
  color: #909399;
}

.ocr-hint {
  color: #67c23a;
  font-size: 13px;
  margin-top: 8px;
}

/* 上传进度遮罩 */
.upload-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(255, 255, 255, 0.95);
  z-index: 100;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
}

.upload-overlay-content {
  text-align: center;
  padding: 40px;
}

.upload-overlay-icon {
  font-size: 48px;
  color: #409eff;
  animation: rotating 2s linear infinite;
  margin-bottom: 16px;
}

@keyframes rotating {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.upload-overlay-text {
  font-size: 16px;
  color: #303133;
  font-weight: 500;
  margin-bottom: 8px;
}

.upload-overlay-subtext {
  font-size: 13px;
  color: #909399;
}

/* OCR结果区域样式 */
.ocr-result-section {
  background-color: #f5f7fa;
  border-radius: 8px;
  padding: 20px;
  margin-top: 20px;
}

.result-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.header-left h4 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
}

.validation-alert {
  margin-bottom: 16px;
}

/* 校准表单样式 */
.calibration-form {
  background-color: #fff;
  border-radius: 8px;
  padding: 16px;
}

/* 多发货单校准样式 */
.multi-order-calibration {
  .order-calibration-section {
    background-color: #f5f7fa;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 20px;
    border: 1px solid #e4e7ed;
  }

  .order-calibration-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e4e7ed;

    .order-no-text {
      font-weight: 600;
      font-size: 16px;
      color: #303133;
    }

    .item-count {
      color: #909399;
      font-size: 13px;
    }
  }

  .grouped-items-table {
    background-color: #fff;
    border-radius: 4px;
  }
}

.calibration-item {
  background-color: #f5f7fa;
  border-radius: 4px;
  padding: 12px;
  margin-bottom: 12px;
}

.item-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  font-weight: 500;
  color: #606266;
}

/* 结果数据展示样式 */
.result-data {
  background-color: #fff;
  border-radius: 8px;
  padding: 16px;
}

.data-section {
  margin-bottom: 20px;
}

.data-section h5 {
  margin: 0 0 12px 0;
  font-size: 14px;
  font-weight: 600;
  color: #303133;
}

/* 上传进度样式 */
.upload-progress {
  padding: 40px 20px;
  text-align: center;
}

.progress-text {
  margin-top: 16px;
  color: #606266;
}

/* 识别中状态样式 */
.recognizing-status {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  gap: 16px;
}

.recognizing-status .sub-text {
  font-size: 13px;
  color: #909399;
}

.loading-icon {
  font-size: 40px;
  animation: rotating 2s linear infinite;
  color: #409eff;
}

@keyframes rotating {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.address-select-group {
  display: flex;
  gap: 12px;
  width: 100%;
}

.address-select {
  flex: 1;
}

/* 表单项标签样式优化 */
:deep(.el-form-item__label) {
  font-weight: 500;
  color: #1f2329;
  padding-right: 12px;
}

/* 输入框焦点样式 */
:deep(.el-input__wrapper.is-focus) {
  box-shadow: 0 0 0 1px #409EFF inset;
}

/* 选择器下拉菜单样式 */
:deep(.el-select-dropdown__item) {
  padding: 8px 16px;
}

:deep(.el-select-dropdown__item.selected) {
  font-weight: 600;
  color: #409EFF;
}

/* 费用明细单位显示样式 */
.unit-price-cell,
.quantity-cell {
  display: flex;
  align-items: center;
  gap: 4px;
}

.unit-price-cell {
  .el-input-number {
    flex: 1;
    min-width: 60px;
  }
}

.unit-text {
  color: #606266;
  font-size: 13px;
  white-space: nowrap;
}

/* 批量操作工具栏样式 */
.batch-actions-bar {
  display: flex;
  align-items: center;
  padding: 12px 16px;
  background-color: #f5f7fa;
  border: 1px solid #e4e7ed;
  border-bottom: none;
  border-radius: 4px 4px 0 0;
}

/* 商品明细表格样式 - 与全站统一 */
.order-items-table {
  font-size: 14px;

  :deep(.el-table__header) {
    th {
      background-color: #f5f7fa !important;
      font-weight: 600;
      color: #606266;
      height: 44px;
      border-bottom: 1px solid #e4e7ed;
      font-size: 14px;

      .cell {
        line-height: 20px;
        white-space: nowrap;
      }
    }
  }

  :deep(.el-table__row) {
    transition: background-color 0.2s;
    font-size: 14px;

    &:hover {
      background-color: #f5f7fa !important;
    }

    td {
      border-bottom: 1px solid #ebeef5;
      padding: 8px;
      font-size: 14px;
    }

    &:nth-child(even) {
      background-color: #fafafa;
    }
  }

  :deep(.el-table__row.table-row-hover:hover) {
    background-color: #f5f7fa !important;
  }

  /* 单位选择器样式 */
  :deep(.el-select) {
    .el-input__wrapper {
      padding: 0 8px;
    }
  }

  /* 确保输入框和选择器字号一致 */
  :deep(.el-input),
  :deep(.el-input-number),
  :deep(.el-select) {
    font-size: 14px;
  }
}

/* 其他费用表格样式 - 与全站统一 */
.other-fees-table {
  font-size: 14px;

  :deep(.el-table__header) {
    th {
      background-color: #f5f7fa !important;
      font-weight: 600;
      color: #606266;
      height: 44px;
      border-bottom: 1px solid #e4e7ed;
      font-size: 14px;

      .cell {
        line-height: 20px;
        white-space: nowrap;
      }
    }
  }

  :deep(.el-table__row) {
    transition: background-color 0.2s;
    font-size: 14px;

    &:hover {
      background-color: #f5f7fa !important;
    }

    td {
      border-bottom: 1px solid #ebeef5;
      padding: 8px;
      font-size: 14px;
    }

    &:nth-child(even) {
      background-color: #fafafa;
    }
  }

  :deep(.el-table__row.table-row-hover:hover) {
    background-color: #f5f7fa !important;
  }

  /* 确保输入框和选择器字号一致 */
  :deep(.el-input),
  :deep(.el-input-number),
  :deep(.el-select) {
    font-size: 14px;
  }
}

/* 整单备注区域样式 */
.remark-section {
  margin-top: 24px;
  padding: 16px 20px;
  background: linear-gradient(135deg, #f8f9fa 0%, #f0f2f5 100%);
  border-radius: 8px;
  border: 1px solid #e4e7ed;

  .remark-title {
    font-size: 14px;
    font-weight: 600;
    color: #606266;
  }

  .remark-form-item {
    margin-bottom: 0;
    margin-top: 8px;
  }

  .remark-input {
    :deep(.el-textarea__inner) {
      border-radius: 6px;
      font-size: 14px;
      line-height: 1.6;
      padding: 12px;
      min-height: 80px;

      &::placeholder {
        color: #a8abb2;
      }

      &:focus {
        border-color: #409eff;
        box-shadow: 0 0 0 2px rgba(64, 158, 255, 0.1);
      }
    }
  }
}

/* 统一的明细区域样式 - 无边框 */
.items-section {
  margin: 0 16px 6px 16px;
  padding: 10px 12px;
  background: #fff;
  border-radius: 0;
  border: none;
  border-bottom: 1px solid #e4e7ed;

  .items-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-bottom: 10px;
    border-bottom: 1px solid #ebeef5;
    font-weight: 600;
    color: #303133;
    font-size: 14px;
  }

  .empty-fees {
    padding: 16px 0;
    background: #fafafa;
    border-radius: 6px;
    margin-top: 4px;
    min-height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
}

/* 简化的整单备注区域 */
.remark-section-simple {
  padding: 10px 12px;
  background: #fff;
  border-radius: 0;
  border: none;
  border-bottom: 1px solid #e4e7ed;
  margin: 0 16px 8px 16px;
}

/* 费用明细输入框样式优化 */
.unit-price-cell,
.quantity-cell {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;

  .unit-text {
    color: #606266;
    font-size: 13px;
    font-weight: 500;
    white-space: nowrap;
  }
}

/* 响应式布局优化 */
@media (max-width: 1200px) {
  .el-col-8 {
    width: 50%;
  }
}

@media (max-width: 768px) {
  .el-col-8 {
    width: 100%;
  }

  .address-select-group {
    flex-direction: column;
    gap: 8px;
  }

  .remark-section {
    padding: 12px;
  }
}

/* 批次识别信息汇总样式 */
.batch-info-section {
  margin: 16px 0;
  
  .batch-summary-alert {
    margin-top: 12px;
  }
}

/* 按发货单号分组的商品明细样式 */
.order-group-section {
  margin-bottom: 20px;
  border: 1px solid #e4e7ed;
  border-radius: 8px;
  overflow: hidden;

  &.multi-group {
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  }

  .order-group-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    background: linear-gradient(135deg, #f5f7fa 0%, #eef1f6 100%);
    border-bottom: 1px solid #e4e7ed;

    .order-no-text {
      font-weight: 600;
      color: #303133;
      font-size: 14px;
    }

    .file-name-text {
      color: #909399;
      font-size: 12px;
    }

    .item-count {
      margin-left: auto;
      color: #67c23a;
      font-size: 13px;
      font-weight: 500;
    }
  }

  .grouped-items-table {
    border: none;

    :deep(.el-table__header) {
      th {
        background-color: #fafafa !important;
        font-weight: 600;
        color: #606266;
      }
    }
  }
}

/* 不同分组的视觉区分 */
.order-group-section:nth-child(odd) {
  .order-group-header {
    background: linear-gradient(135deg, #f0f9ff 0%, #e6f4ff 100%);
  }
}

.order-group-section:nth-child(even) {
  .order-group-header {
    background: linear-gradient(135deg, #f6ffed 0%, #e6f7e6 100%);
  }
}

/* 多发货单号/订单号显示样式 */
.multi-order-numbers {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 4px 0;

  .order-number-tag {
    margin: 0;
    font-family: 'Microsoft YaHei', sans-serif;
  }
}

/* 汇总信息中的标签样式 */
.multi-order-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

/* 运费信息展示模块样式 */
.freight-info-section {
  margin: 20px 0;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
  background: #fff;
}

.freight-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  background: linear-gradient(135deg, #f5f7fa 0%, #e4e7ed 100%);
  border-bottom: 1px solid #e4e7ed;
  cursor: pointer;
  transition: background-color 0.2s;

  &:hover {
    background: linear-gradient(135deg, #e8f4ff 0%, #d9ecff 100%);
  }

  .section-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
    font-weight: 600;
    color: #303133;

    .el-icon {
      font-size: 18px;
      color: #409eff;
    }
  }

  .header-right {
    display: flex;
    align-items: center;
  }

  .expand-icon {
    font-size: 16px;
    color: #909399;
    transition: transform 0.3s;

    &.is-expanded {
      transform: rotate(180deg);
    }
  }
}

.freight-detail-content {
  padding: 16px;
}

/* 基础信息 */
.freight-base-info {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 12px;
  margin-bottom: 20px;
  padding: 12px;
  background: #f8f9fa;
  border-radius: 6px;

  .info-item {
    display: flex;
    align-items: center;
    gap: 8px;

    .info-label {
      font-size: 13px;
      color: #606266;
      font-weight: 500;
      white-space: nowrap;
    }

    .info-value {
      font-size: 13px;
      color: #303133;
      font-weight: 500;

      &.highlight-weight {
        color: #409eff;
        font-size: 14px;
        font-weight: 600;
      }
    }
  }
}

/* 规则信息 */
.freight-rule-info {
  margin-bottom: 20px;
  border: 1px solid #e4e7ed;
  border-radius: 6px;
  overflow: hidden;

  .rule-header {
    padding: 10px 12px;
    background: #ecf5ff;
    border-bottom: 1px solid #d9ecff;

    .rule-title {
      font-size: 13px;
      font-weight: 600;
      color: #409eff;
    }
  }

  .rule-detail {
    padding: 12px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;

    .rule-item {
      display: flex;
      align-items: center;
      gap: 8px;

      .rule-label {
        font-size: 12px;
        color: #909399;
        white-space: nowrap;
      }

      .rule-value {
        font-size: 13px;
        color: #303133;
        font-weight: 500;
      }
    }
  }
}

/* 计算过程 */
.freight-calculation-process {
  margin-bottom: 20px;
  border: 1px solid #e4e7ed;
  border-radius: 6px;
  overflow: hidden;

  .process-header {
    padding: 10px 12px;
    background: #f0f9eb;
    border-bottom: 1px solid #e1f3d8;

    .process-title {
      font-size: 13px;
      font-weight: 600;
      color: #67c23a;
    }
  }

  .process-steps {
    padding: 12px;
    display: flex;
    flex-direction: row;
    gap: 16px;
    overflow-x: auto;
  }

  .process-step {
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

    &:hover {
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      transform: translateY(-2px);
    }

    &.highlight-step {
      background: #fdf6ec;
      border-color: #e6a23c;

      .step-number {
        background: #e6a23c;
        color: #fff;
      }
    }

    .step-number {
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

    .step-content {
      text-align: center;

      .step-title {
        font-size: 13px;
        font-weight: 600;
        color: #303133;
        margin-bottom: 8px;
      }

      .step-formula {
        margin-bottom: 6px;

        code {
          display: inline-block;
          padding: 4px 8px;
          background: #fff;
          border: 1px solid #e4e7ed;
          border-radius: 4px;
          font-family: 'Consolas', 'Monaco', monospace;
          font-size: 11px;
          color: #606266;
        }
      }

      .step-result {
        font-size: 12px;
        color: #67c23a;
        font-weight: 600;
      }
    }
  }
}

/* 费用明细 */
.freight-fee-detail {
  margin-bottom: 20px;
  border: 1px solid #e4e7ed;
  border-radius: 6px;
  overflow: hidden;

  .fee-detail-header {
    padding: 10px 12px;
    background: #f4f4f5;
    border-bottom: 1px solid #e9e9eb;

    .fee-detail-title {
      font-size: 13px;
      font-weight: 600;
      color: #606266;
    }
  }

  .fee-detail-content {
    padding: 12px;

    .fee-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid #f0f0f0;

      &:last-child {
        border-bottom: none;
      }

      .fee-name {
        font-size: 13px;
        color: #303133;
        font-weight: 500;
      }

      .fee-range {
        font-size: 12px;
        color: #909399;
      }

      .fee-price {
        font-size: 14px;
        color: #f56c6c;
        font-weight: 600;
      }
    }
  }
}

/* 最终结果 */
.freight-final-result {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: linear-gradient(135deg, #ecf5ff 0%, #d9ecff 100%);
  border-radius: 6px;
  margin-bottom: 16px;

  .result-label {
    font-size: 14px;
    font-weight: 600;
    color: #303133;
  }

  .result-value {
    font-size: 24px;
    font-weight: 700;
    color: #c0c4cc;

    &.has-value {
      color: #f56c6c;
    }
  }
}

/* 未匹配规则提示 */
.freight-no-rule {
  .no-rule-tips {
    margin-top: 8px;
    font-size: 12px;
    color: #e6a23c;

    p {
      margin: 0 0 4px 0;
    }

    ul {
      margin: 0;
      padding-left: 16px;

      li {
        margin: 2px 0;
      }
    }
  }
}

/* OCR图片预览缩略图列表 */
.ocr-image-preview-list {
  margin-top: 16px;
  padding: 12px;
  background: #f5f7fa;
  border-radius: 8px;
  border: 1px dashed #dcdfe6;
}

.preview-list-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.preview-list-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
}

.preview-list-hint {
  font-size: 12px;
  color: #909399;
}

.preview-image-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
  gap: 12px;
}

.preview-image-item {
  position: relative;
  cursor: pointer;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #e4e7ed;
  transition: all 0.2s;
  background: #fff;

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    border-color: #409eff;

    .preview-image-overlay {
      opacity: 1;
    }
  }
}

.preview-thumb {
  width: 100%;
  height: 100px;
  object-fit: cover;
  display: block;
}

.preview-image-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.2s;

  .el-icon {
    font-size: 24px;
    color: #fff;
  }
}

.preview-image-name {
  padding: 6px 8px;
  font-size: 12px;
  color: #606266;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  background: #fafafa;
  border-top: 1px solid #f0f0f0;
}

/* 全屏图片预览 */
.image-preview-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.9);
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  animation: fadeIn 0.2s;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.image-preview-container {
  transform-origin: center center;
  transition: transform 0.2s;
  max-width: 90vw;
  max-height: 80vh;
  display: flex;
  align-items: center;
  justify-content: center;
}

.preview-image {
  max-width: 100%;
  max-height: 80vh;
  object-fit: contain;
  border-radius: 4px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
}

.image-preview-controls {
  position: fixed;
  bottom: 20px;
  left: 50%;
  transform: translateX(-50%);
  background: rgba(255, 255, 255, 0.95);
  padding: 12px 20px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  gap: 16px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
  z-index: 2001;
}

.preview-scale-info {
  font-size: 14px;
  color: #606266;
  font-weight: 500;
  min-width: 80px;
  text-align: center;
}

.preview-buttons {
  display: flex;
  gap: 8px;
}

.scale-selector-popover {
  position: fixed;
  bottom: 80px;
  left: 50%;
  transform: translateX(-50%);
  background: #fff;
  padding: 16px;
  border-radius: 8px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
  z-index: 2002;
  animation: slideUp 0.2s;
}

@keyframes slideUp {
  from { opacity: 0; transform: translateX(-50%) translateY(10px); }
  to { opacity: 1; transform: translateX(-50%) translateY(0); }
}

.scale-selector-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 12px;
  text-align: center;
}

.scale-options {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: center;
}

@media (max-width: 768px) {
  .preview-image-grid {
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 8px;
  }

  .preview-thumb {
    height: 80px;
  }

  .image-preview-controls {
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
  }

  .preview-buttons {
    flex-wrap: wrap;
    justify-content: center;
  }
}
</style>
