export const importSummary = {
  inserted: 2,
  updated: 1,
  skipped: 0,
  issues: [
    {
      row: 4,
      code: 'IMAGE_DOWNLOAD_FAILED',
      message: 'Image download timed out',
      severity: 'warning',
    },
  ],
};

export const products = [
  {
    id: 1,
    externalCode: 'EXT-001',
    name: 'E2E Product',
    price: '1500.00',
    discount: '10.00',
    thumbnail: null,
  },
];

export const productDetail = {
  id: 1,
  externalCode: 'EXT-001',
  name: 'E2E Product',
  description: 'Detail loaded in e2e',
  price: '1500.00',
  discount: '10.00',
  attributes: [
    { name: 'Color', value: 'Black' },
    { name: 'Size', value: 'L' },
  ],
  images: [
    {
      sourceUrl: 'https://cdn.example/e2e.jpg',
      path: '/uploads/products/EXT-001/e2e.jpg',
    },
  ],
};
