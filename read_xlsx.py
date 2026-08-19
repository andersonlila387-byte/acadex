import pandas as pd
df = pd.read_excel('COS 101- COMP SC.xlsx', nrows=5)
print('COLUMNS:', df.columns.tolist())
print(df.to_string())
