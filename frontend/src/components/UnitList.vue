<template>
  <div class="unit-list">
    <el-table :data="sortedUnits" stripe>
      <el-table-column prop="code" label="单位代码" min-width="120" />
      <el-table-column prop="name" label="单位名称" min-width="120" />
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column label="类型" width="100">
        <template #default="{ row }">
          <el-tag v-if="row.is_preset" type="success">预设</el-tag>
          <el-tag v-else type="info">自定义</el-tag>
        </template>
      </el-table-column>
      <el-table-column v-if="pricingType === 'per_weight'" label="换算信息" min-width="200">
        <template #default="{ row }">
          <span v-if="row.conversionRate">
            1{{ row.name }} = {{ row.conversionRate }}千克
          </span>
          <span v-else-if="row.baseUnit">基准单位</span>
          <span v-else>-</span>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <el-button type="primary" link @click="handleEdit(row)">
            编辑
          </el-button>
          <el-button 
            type="danger" 
            link 
            @click="handleDelete(row)"
            :disabled="row.is_preset"
          >
            删除
          </el-button>
        </template>
      </el-table-column>
    </el-table>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  units: {
    type: Array,
    default: () => []
  },
  pricingType: {
    type: String,
    required: true
  }
})

const emit = defineEmits(['edit', 'delete'])

// 按排序排序
const sortedUnits = computed(() => {
  return [...props.units].sort((a, b) => a.sort - b.sort)
})

const handleEdit = (row) => {
  emit('edit', row, props.pricingType)
}

const handleDelete = (row) => {
  emit('delete', row, props.pricingType)
}
</script>

<style scoped lang="scss">
.unit-list {
  padding: 10px 0;
}
</style>
