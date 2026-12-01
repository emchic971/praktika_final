"""
Экспорт исходных данных из Excel-файлов (Прил_2) в data/seed.json.
Запуск:
    python scripts/export_seed.py [путь_к_папке_с_xlsx]

Скрипт не изменяет исходные файлы. Повторный запуск безопасен.
"""
from __future__ import annotations

import json
import re
import sys
from datetime import datetime
from pathlib import Path

import openpyxl

DEFAULT_SOURCE = Path(
    r"C:\Users\Admin\Desktop\БУ\Задание 1\Прил_2_ОЗ_КИМ_09.02.07-2-2027"
)
PROJECT_ROOT = Path(__file__).resolve().parent.parent

ORDER_STATUSES = {
    1: "Выполнен",
    2: "Выполнен",
    3: "Выполнен",
    4: "Выполнен",
    5: "Выполнен",
    6: "Выполнен",
    7: "Выполнен",
    8: "Выполнен",
    9: "Собран",
    10: "Новый",
}


def norm(value: str) -> str:
    """Нормализация названий: убираем лишние пробелы, приводим к нижнему регистру."""
    return re.sub(r"\s+", " ", str(value or "")).strip().lower()


def clean(value: str) -> str:
    return re.sub(r"\s+", " ", str(value or "")).strip()


def read_rows(path: Path) -> list[dict]:
    wb = openpyxl.load_workbook(path, data_only=True)
    ws = wb.worksheets[0]
    rows = list(ws.iter_rows(values_only=True))
    headers = [clean(h) for h in rows[0]]
    result = []
    for row in rows[1:]:
        if not any(cell is not None and str(cell).strip() for cell in row):
            continue
        result.append({headers[i]: row[i] for i in range(len(headers))})
    return result


def main() -> None:
    source = Path(sys.argv[1]) if len(sys.argv) > 1 else DEFAULT_SOURCE
    out_path = PROJECT_ROOT / "data" / "seed.json"
    out_path.parent.mkdir(parents=True, exist_ok=True)

    sizes = [
        float(row["Размер"])
        for row in read_rows(source / "Sizes_import.xlsx")
        if row["Размер"] is not None
    ]

    products = []
    for row in read_rows(source / "Products_import.xlsx"):
        products.append(
            {
                "category": clean(row["Категория"]),
                "subcategory": clean(row["Подкатегория"]),
                "manufacturer": clean(row["Производство"]),
                "name": clean(row["Наименование товара"]),
                "image": clean(row["Изображение"]),
                "description": clean(row["Описание"]),
                "composition": clean(row["Состав"]),
                "price": float(row["Цена"]),
            }
        )

    product_index = {}
    for p in products:
        product_index[(norm(p["name"]), norm(p["manufacturer"]))] = p

    def find_product(name: str, manufacturer: str) -> dict | None:
        key = (norm(name), norm(manufacturer))
        if key in product_index:
            return product_index[key]
        candidates = [
            p for p in products if norm(p["manufacturer"]) == norm(manufacturer)
        ]
        for p in candidates:
            if norm(p["name"]).startswith(norm(name)):
                return p
        for p in candidates:
            if norm(name).startswith(norm(p["name"])):
                return p
        return None

    stock = []
    for row in read_rows(source / "Stock_Items_import.xlsx"):
        product = find_product(row["Наименование товара"], row["Производство"])
        if product is None:
            raise SystemExit(
                f"Не найден товар для остатка: {row['Наименование товара']!r} / {row['Производство']!r}"
            )
        stock.append(
            {
                "product_name": product["name"],
                "manufacturer": product["manufacturer"],
                "size": float(row["Размер"]),
                "quantity": int(row["Количество доступное для заказа"]),
            }
        )

    users = []
    for i, row in enumerate(read_rows(source / "Users_import.xlsx"), start=1):
        login = clean(row["Логин"])
        users.append(
            {
                "last_name": clean(row["Фамилия"]),
                "first_name": clean(row["Имя"]),
                "middle_name": clean(row["Отчетсво"]),
                "login": login,
                "role": {
                    "Администратор": "admin",
                    "Менеджер": "manager",
                    "Авторизованный пользователь": "user",
                }[clean(row["Роль"])],
                "email": f"{login}@chudo-obuv.ru",
                "phone": f"+7 (900) 100-00-{i:02d}",
            }
        )

    user_index = {
        (norm(u["last_name"]), norm(u["first_name"]), norm(u["middle_name"])): u
        for u in users
    }

    orders: dict[int, dict] = {}
    for row in read_rows(source / "Orders_import.xlsx"):
        number = int(row["Номер заказа"])
        fio = clean(row["ФИО"]).split()
        last_name, first_name, middle_name = (fio + ["", "", ""])[:3]
        product = find_product(row["Наименование товара"], row["Производство"])
        if product is None:
            raise SystemExit(
                f"Не найден товар для заказа: {row['Наименование товара']!r} / {row['Производство']!r}"
            )
        date_value = row["Дата заказа"]
        if isinstance(date_value, datetime):
            date_str = date_value.strftime("%Y-%m-%d")
        else:
            date_str = str(date_value)[:10]

        matched_user = user_index.get(
            (norm(last_name), norm(first_name), norm(middle_name))
        )
        order = orders.setdefault(
            number,
            {
                "number": number,
                "date": date_str,
                "last_name": last_name,
                "first_name": first_name,
                "middle_name": middle_name,
                "status": ORDER_STATUSES.get(number, "Выполнен"),
                "items": [],
                "user_login": matched_user["login"] if matched_user else None,
            },
        )
        order["items"].append(
            {
                "product_name": product["name"],
                "manufacturer": product["manufacturer"],
                "size": float(row["Размер"]),
                "quantity": int(row["Количество"]),
                "unit_price": float(row["Цена за единицу"]),
            }
        )

    # Проверка: каждой позиции заказа соответствует товарная позиция на складе
    stock_keys = {
        (norm(s["product_name"]), norm(s["manufacturer"]), s["size"]) for s in stock
    }
    missing = []
    for order in orders.values():
        for item in order["items"]:
            key = (norm(item["product_name"]), norm(item["manufacturer"]), item["size"])
            if key not in stock_keys:
                missing.append(key)
    if missing:
        print("ВНИМАНИЕ: нет складских позиций для:")
        for key in sorted(set(missing)):
            print("  ", key)

    seed = {
        "generated_at": datetime.now().isoformat(timespec="seconds"),
        "source": str(source),
        "sizes": sizes,
        "users": users,
        "products": products,
        "stock": stock,
        "orders": [orders[n] for n in sorted(orders)],
    }
    out_path.write_text(
        json.dumps(seed, ensure_ascii=False, indent=2), encoding="utf-8"
    )
    print(
        f"OK: {len(products)} товаров, {len(stock)} складских позиций, "
        f"{len(users)} пользователей, {len(orders)} заказов -> {out_path}"
    )


if __name__ == "__main__":
    main()
