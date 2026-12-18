import request from '@/utils/request'

// 上传并识别（config 可传 onUploadProgress 等 axios 配置）
export function uploadAndRecognize(formData, config = {}) {
  return request({
    url: '/ocr/upload-and-recognize',
    method: 'post',
    data: formData,
    headers: {
      'Content-Type': 'multipart/form-data',
    },
    ...config,
  })
}

// 重新识别
export function reRecognize(imagePath) {
  return request({
    url: '/ocr/re-recognize',
    method: 'post',
    data: { image_path: imagePath },
  })
}

// 校准并写回
export function calibrateOcr(data) {
  return request({
    url: '/ocr/save-calibrated',
    method: 'post',
    data,
  })
}

// 删除图片
export function deleteOcrImage(imagePath) {
  return request({
    url: '/ocr/delete-image',
    method: 'post',
    data: { image_path: imagePath },
  })
}

// OCR 配置列表
export function getOcrConfigs() {
  return request({
    url: '/ocr-config',
    method: 'get',
  })
}

// 更新 OCR 配置
export function updateOcrConfig(data) {
  return request({
    url: '/ocr-config',
    method: 'put',
    data,
  })
}

// 测试 OCR 配置
export function testOcrConfig(data) {
  return request({
    url: '/ocr-config/test',
    method: 'post',
    data,
  })
}

// OCR 配置操作日志
export function getOcrConfigLogs(params) {
  return request({
    url: '/ocr-config/logs',
    method: 'get',
    params,
  })
}
