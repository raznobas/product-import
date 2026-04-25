export interface ProductListItem {
  id: number;
  externalCode: string;
  name: string;
  price: string;
  discount: string;
  thumbnail: string | null;
}

export interface ProductAttribute {
  name: string;
  value: string;
}

export interface ProductImage {
  sourceUrl: string;
  path: string;
}

export interface ProductDetail {
  id: number;
  externalCode: string;
  name: string;
  description: string | null;
  price: string;
  discount: string;
  attributes: ProductAttribute[];
  images: ProductImage[];
}

export interface ApiErrorEnvelope {
  code: string;
  message: string;
  details: unknown;
}
