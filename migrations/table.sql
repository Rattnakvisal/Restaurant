-- Sequences for users and products
-- Sequences
create sequence user_id_seq start with 1 increment by 1 nocache nocycle;
create sequence product_id_seq start with 1 increment by 1 nocache nocycle;
create sequence order_id_seq start with 1 increment by 1 nocache nocycle;
create sequence order_item_id_seq start with 1 increment by 1 nocache nocycle;

-- Drop existing tables if they exist
drop table users cascade constraints;
drop table products cascade constraints;
drop table orders cascade constraints;
drop table order_items cascade constraints;
-- Create users table
create table users (
   id             number default user_id_seq.nextval primary key,
   name           varchar2(50) not null,
   email          varchar2(100) not null unique,
   password_hash  varchar2(255) not null,
   role           varchar2(50) default 'user',
   remember_token varchar2(255),
   is_deleted     number(1) default 0,
   created_at     timestamp default current_timestamp
);

-- Create products table
create table products (
   id           number default product_id_seq.nextval primary key,
   name         varchar2(255) not null,
   description  clob,
   price        number(10,2) not null,
   category     varchar2(100),
   image_url    varchar2(255),
   is_available number(1) default 1,
   is_deleted   number(1) default 0,
   created_at   timestamp default current_timestamp,
   updated_at   timestamp default current_timestamp
);

-- Create orders table
create table orders (
   id           number default order_id_seq.nextval primary key,
   user_id      number not null,
   total_amount number(10,2) not null,
   status       varchar2(50) default 'pending',
   created_at   timestamp default current_timestamp,
   updated_at   timestamp default current_timestamp,
   constraint fk_orders_user foreign key ( user_id )
      references users ( id )
);

-- Create order_items table
create table order_items (
   id         number default order_item_id_seq.nextval primary key,
   order_id   number not null,
   product_id number not null,
   quantity   number default 1 check ( quantity > 0 ),
   price      number(10,2) not null,
   constraint fk_order_items_order foreign key ( order_id )
      references orders ( id ),
   constraint fk_order_items_product foreign key ( product_id )
      references products ( id )
);